import { defineStore } from "pinia";
import api from "../api/api";

/**
 * Normalizes Laravel / Axios error payloads into a single readable string.
 * Checks custom `error` keys, Laravel `errors` validation maps, and standard `message` fields.
 */
function extractApiError(err, fallbackMessage) {
    // No `response` usually means a network drop, timeout, or CORS/client-side failure
    if (!err?.response) {
        return err?.message || fallbackMessage;
    }

    const data = err.response.data;

    // Plain-text error responses
    if (typeof data === "string") {
        return data;
    }

    // Custom domain/business error field (e.g., "last man standing" rejections)
    if (data?.error) {
        return data.error;
    }

    // Standard Laravel 422 validation object: { errors: { email: ["..."] } }
    if (data?.errors && typeof data.errors === "object") {
        const firstFieldErrors = Object.values(data.errors)
            .flat()
            .filter(Boolean);
        if (firstFieldErrors.length > 0) {
            return firstFieldErrors.join(" ");
        }
    }

    return data?.message || fallbackMessage;
}

/**
 * Identifies requests cancelled intentionally via AbortController so they aren't treated as errors.
 */
function isAbortError(err) {
    return (
        err?.name === "AbortError" ||
        err?.name === "CanceledError" ||
        err?.code === "ERR_CANCELED" ||
        api.isCancel?.(err)
    );
}

export const useUserStore = defineStore("userStore", {
    state: () => ({
        users: [], // Current page of staff/admin records displayed in the table
        currentPage: 1,
        itemsPerPage: 10,
        lastPage: 1,
        totalItems: 0,
        searchQuery: "", // Persisted so pagination/refreshes keep the active search
        roleFilter: "", // Persisted role filter (e.g., "admin", "staff")
        statusFilter: "", // Persisted status filter (e.g., "active", "deactivated")
        currentAbortController: null, // Tracks the in-flight GET /users request for cancellation
        loading: false, // True while fetching the user list
        mutating: false, // True while creating, editing, or toggling a user's status
        errors: null, // Latest user-facing error message from an action
    }),

    actions: {
        /**
         * Fetches paginated users using explicit args or falling back to current store filters.
         */
        async fetchUsers(
            page = this.currentPage,
            perPage = this.itemsPerPage,
            search = this.searchQuery,
            role = this.roleFilter,
            status = this.statusFilter,
        ) {
            this.loading = true;
            this.errors = null;

            // Cancel any older search/filter request so slow responses can't overwrite newer ones
            if (this.currentAbortController) {
                this.currentAbortController.abort();
            }

            const controller = new AbortController();
            this.currentAbortController = controller;

            try {
                const res = await api.get("/users", {
                    params: {
                        page,
                        per_page: perPage,
                        search,
                        role,
                        status,
                    },
                    signal: controller.signal,
                });

                // Bail out if this request was aborted before state updates ran
                if (controller.signal.aborted) {
                    return {
                        success: false,
                        aborted: true,
                        message: "Request aborted.",
                    };
                }

                const payload = res.data;

                // Support both Laravel API Resources and plain arrays/paginators
                const items = Array.isArray(payload?.data)
                    ? payload.data
                    : Array.isArray(payload)
                      ? payload
                      : [];

                const paginationSource = payload?.meta || payload || {};

                // Commit fetched list, pagination metadata, and active filters to state
                this.users = items;
                this.currentPage =
                    Number(paginationSource.current_page) || page;
                this.itemsPerPage =
                    Number(paginationSource.per_page) || perPage;
                this.lastPage = Number(paginationSource.last_page) || 1;
                this.totalItems =
                    Number(paginationSource.total) || items.length;
                this.searchQuery = search;
                this.roleFilter = role;
                this.statusFilter = status;

                // Clear active controller pointer once this request completes
                if (this.currentAbortController === controller) {
                    this.currentAbortController = null;
                }

                return {
                    success: true,
                    message: payload?.message || "Users loaded.",
                    data: this.users,
                };
            } catch (err) {
                // Intentional cancellations (e.g., fast typing) exit quietly without setting error state
                if (isAbortError(err)) {
                    return {
                        success: false,
                        aborted: true,
                        message: "Request aborted.",
                    };
                }

                const message = extractApiError(err, "Failed to load users.");
                this.errors = message;
                return { success: false, message };
            } finally {
                // Only reset `loading` if no newer request is still active
                if (this.currentAbortController === controller) {
                    this.currentAbortController = null;
                }

                if (!this.currentAbortController) {
                    this.loading = false;
                }
            }
        },

        /**
         * Creates a new staff/admin account and prepends it to the local list when returned.
         */
        async addUser(userData) {
            this.mutating = true;
            this.loading = true;
            this.errors = null;

            try {
                const res = await api.post("/users", userData);
                const payload = res.data || {};
                const createdUser = payload.user || payload.data || null;

                // Prepend to `users` and bump `totalItems` for immediate table feedback
                if (createdUser && createdUser.id !== undefined) {
                    this.users.unshift(createdUser);
                    this.totalItems += 1;
                }

                const emailSent =
                    typeof payload.email_sent === "boolean"
                        ? payload.email_sent
                        : typeof payload.emailSent === "boolean"
                        ? payload.emailSent
                        : true;

                return {
                    success: true,
                    message:
                        payload.message ||
                        "Staff account created successfully.",
                    emailSent,
                    data: createdUser,
                };
            } catch (err) {
                const message = extractApiError(err, "Failed to create user.");
                this.errors = message;
                return { success: false, message };
            } finally {
                this.mutating = false;
                this.loading = false;
            }
        },

        async resendTemporaryPassword(userId) {
            this.mutating = true;
            this.errors = null;

            try {
                const response = await axios.post(
                    `/api/users/${userId}/resend-temporary-password`,
                );

                return {
                    success: true,
                    message:
                        response.data?.message ||
                        "Temporary password processed.",
                    emailSent: Boolean(response.data?.email_sent),
                    temporaryPassword:
                        response.data?.temporary_password || null,
                    user: response.data?.user || null,
                };
            } catch (err) {
                const extracted = this.extractErrorMessage(
                    err,
                    "Unable to resend temporary password.",
                );
                this.errors = extracted;

                return {
                    success: false,
                    message: extracted,
                };
            } finally {
                this.mutating = false;
            }
        },

        /**
         * Updates an existing user's profile or role and merges the result into `this.users`.
         */
        async updateUser(id, userData) {
            this.mutating = true;
            this.loading = true;
            this.errors = null;

            try {
                const res = await api.put(`/users/${id}`, userData);
                const payload = res.data || {};
                const index = this.users.findIndex((user) => user.id === id);
                const updatedUser = payload.user || payload.data || null;

                if (index !== -1) {
                    // Prefer server-returned fields; fall back to submitted `userData` if omitted
                    const mergedUser = updatedUser
                        ? { ...this.users[index], ...updatedUser }
                        : { ...this.users[index], ...userData };

                    // `splice` replaces the item cleanly in Vue 3 reactive arrays
                    this.users.splice(index, 1, mergedUser);
                }

                return {
                    success: true,
                    message: payload.message || "User updated successfully.",
                    data: updatedUser,
                };
            } catch (err) {
                const message = extractApiError(err, "Failed to update user.");
                this.errors = message;
                return { success: false, message };
            } finally {
                this.mutating = false;
                this.loading = false;
            }
        },

        /**
         * Toggles a user's active/deactivated status via the backend (enforcing guardrails like "last man standing").
         * Confirmation dialogs are handled in the component before calling this action.
         */
        async toggleUserStatus(id) {
            this.mutating = true;
            this.loading = true;
            this.errors = null;

            try {
                const res = await api.put(`/users/${id}/toggle-status`);
                const payload = res.data || {};
                const index = this.users.findIndex((user) => user.id === id);
                const updatedUser = payload.user || payload.data || null;

                if (index !== -1) {
                    const currentUser = this.users[index];

                    // Trust the backend's new status first; only flip locally as a fallback
                    const nextStatus =
                        updatedUser?.status ??
                        payload.status ??
                        (currentUser.status === "active"
                            ? "deactivated"
                            : "active");

                    const nextUser = updatedUser
                        ? { ...currentUser, ...updatedUser, status: nextStatus }
                        : { ...currentUser, status: nextStatus };

                    this.users.splice(index, 1, nextUser);
                }

                return {
                    success: true,
                    message: payload.message || "User status updated.",
                    data: updatedUser,
                };
            } catch (err) {
                const message = extractApiError(
                    err,
                    "Failed to update user status.",
                );
                this.errors = message;
                return { success: false, message };
            } finally {
                this.mutating = false;
                this.loading = false;
            }
        },
    },
});
