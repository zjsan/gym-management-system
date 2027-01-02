import { defineStore } from "pinia";
import api from "../api/api";

function isCancelError(err, apiClient) {
    return (
        err?.name === "AbortError" ||
        err?.name === "CanceledError" ||
        err?.code === "ERR_CANCELED" ||
        apiClient.isCancel?.(err) === true
    );
}

export const useMemberStore = defineStore("memberStore", {
    state: () => ({
        members: [],
        loading: false,
        sendingQrEmail: false,
        errors: null, // { message: string, fields: Record<string, string[]> } | null
        currentPage: 1,
        itemsPerPage: 10,
        lastPage: 1,
        totalItems: 0,
        statusFilter: "", // '', 'active', 'expiring_soon', 'expired'
        currentAbortController: null,
        qrLoading: false,
        qrData: null,
        adjustingDays: false,
    }),

    actions: {
        unpackResource(response) {
            return (
                response.data?.data ?? response.data?.member ?? response.data
            );
        },

        handleError(err, fallbackMessage) {
            console.error(`Store Error [${fallbackMessage}]:`, err);

            const data = err?.response?.data;
            const firstFieldError = data?.errors
                ? Object.values(data.errors).flat()[0]
                : null;

            const message =
                data?.error ||
                data?.message ||
                firstFieldError ||
                err?.message ||
                fallbackMessage;

            this.errors = {
                message,
                fields:
                    data?.errors && typeof data.errors === "object"
                        ? data.errors
                        : {},
            };

            return message;
        },

        async fetchMembers(page = 1, perPage = 10, search = "") {
            this.loading = true;
            this.errors = null;

            if (this.currentAbortController) {
                this.currentAbortController.abort();
            }

            const controller = new AbortController();
            this.currentAbortController = controller;

            try {
                const res = await api.get("/members", {
                    params: {
                        page,
                        per_page: perPage,
                        search,
                        status: this.statusFilter,
                    },
                    signal: controller.signal,
                });

                if (controller.signal.aborted) {
                    return { success: false, aborted: true };
                }

                const payload = res.data;
                this.members = Array.isArray(payload?.data)
                    ? payload.data
                    : Array.isArray(payload)
                        ? payload
                        : [];

                const paginationSource = payload?.meta || payload || {};
                this.currentPage = paginationSource.current_page || page;
                this.itemsPerPage = paginationSource.per_page || perPage;
                this.lastPage = paginationSource.last_page || 1;
                this.totalItems = paginationSource.total ?? this.members.length;

                return { success: true, data: this.members };
            } catch (err) {
                if (isCancelError(err, api)) {
                    return { success: false, aborted: true };
                }

                const message = this.handleError(err, "Failed to load members.");
                return {
                    success: false,
                    message,
                    status: err?.response?.status ?? null,
                };
            } finally {
                if (this.currentAbortController === controller) {
                    this.currentAbortController = null;
                    this.loading = false;
                }
            }
        },

        setStatusFilter(status, perPage = this.itemsPerPage, search = "") {
            this.statusFilter = status;
            return this.fetchMembers(1, perPage, search);
        },

        async addMember(memberData) {
            this.loading = true;
            this.errors = null;
            try {
                const res = await api.post("/members", memberData);
                const newMember = this.unpackResource(res);

                if (newMember) {
                    if (this.currentPage === 1) {
                        this.members.unshift(newMember);
                        if (this.members.length > this.itemsPerPage) {
                            this.members.pop();
                        }
                    }
                    this.totalItems += 1;
                }

                return {
                    success: true,
                    message: res.data?.message || "Member created successfully.",
                    member: newMember,
                };
            } catch (err) {
                const message = this.handleError(err, "Create error occurred.");
                return {
                    success: false,
                    message,
                    status: err?.response?.status ?? null,
                };
            } finally {
                this.loading = false;
            }
        },

        async updateMember(id, memberData) {
            this.loading = true;
            this.errors = null;
            try {
                const isFormData =
                    typeof FormData !== "undefined" &&
                    memberData instanceof FormData;
                const res = isFormData
                    ? await api.post(`/members/${id}`, memberData)
                    : await api.put(`/members/${id}`, memberData);

                const updatedMember = this.unpackResource(res);
                this.updateLocalState(id, updatedMember);

                return {
                    success: true,
                    message: res.data?.message || "Member updated successfully.",
                    member: updatedMember,
                };
            } catch (err) {
                const message = this.handleError(err, "Update error occurred.");
                return {
                    success: false,
                    message,
                    status: err?.response?.status ?? null,
                };
            } finally {
                this.loading = false;
            }
        },

        async renewMember(id) {
            this.loading = true;
            this.errors = null;
            try {
                const res = await api.put(`/members/${id}/renew`);
                const updatedMember = this.unpackResource(res);

                this.updateLocalState(id, updatedMember);
                return {
                    success: true,
                    message: res.data?.message || "Membership renewed successfully.",
                    member: updatedMember,
                };
            } catch (err) {
                const message = this.handleError(err, "Renewal error occurred.");
                return {
                    success: false,
                    message,
                    status: err?.response?.status ?? null,
                };
            } finally {
                this.loading = false;
            }
        },

        async adjustMemberDays(id, daysCount) {
            this.adjustingDays = true;
            this.errors = null;
            try {
                const res = await api.put(`/members/${id}/adjust-days`, {
                    days: daysCount,
                });
                const updatedMember = this.unpackResource(res);

                this.updateLocalState(id, updatedMember);
                return {
                    success: true,
                    message: res.data?.message || "Membership days adjusted.",
                    member: updatedMember,
                };
            } catch (err) {
                const message = this.handleError(
                    err,
                    "Failed to adjust membership dates.",
                );
                return {
                    success: false,
                    message,
                    status: err?.response?.status ?? null,
                };
            } finally {
                this.adjustingDays = false;
            }
        },

        updateLocalState(id, updatedMember) {
            if (!updatedMember) return;
            const index = this.members.findIndex((m) => m.id === id);
            if (index !== -1) {
                this.members.splice(index, 1, updatedMember);
            }
        },

        async fetchMemberQrCode(id) {
            this.qrLoading = true;
            this.errors = null;
            try {
                const res = await api.get(`/members/${id}/qr-code`);
                const data = this.unpackResource(res);
                this.qrData = data;
                return { success: true, data };
            } catch (err) {
                const message = this.handleError(
                    err,
                    "Failed to load member QR code.",
                );
                return {
                    success: false,
                    message,
                    status: err?.response?.status ?? null,
                };
            } finally {
                this.qrLoading = false;
            }
        },

        async regenerateMemberQrToken(id) {
            this.qrLoading = true;
            this.errors = null;
            try {
                const res = await api.post(`/members/${id}/regenerate-qr`);
                const updatedMember = this.unpackResource(res);

                this.updateLocalState(id, updatedMember);
                if (this.qrData) {
                    this.qrData = updatedMember;
                }

                return {
                    success: true,
                    message: res.data?.message || "QR token regenerated.",
                    data: updatedMember,
                };
            } catch (err) {
                const message = this.handleError(
                    err,
                    "Failed to regenerate QR code token.",
                );
                return {
                    success: false,
                    message,
                    status: err?.response?.status ?? null,
                };
            } finally {
                this.qrLoading = false;
            }
        },

        async sendQrCodeEmail(id) {
            this.sendingQrEmail = true;
            this.errors = null;
            try {
                const response = await api.post(`/members/${id}/send-qr-email`);
                return {
                    success: true,
                    message: response.data?.message || "Email sent successfully!",
                };
            } catch (err) {
                const message = this.handleError(
                    err,
                    "Failed to send QR code email.",
                );
                return {
                    success: false,
                    message,
                    status: err?.response?.status ?? null,
                };
            } finally {
                this.sendingQrEmail = false;
            }
        },

        clearQrData() {
            this.qrData = null;
            this.qrLoading = false;
        },

        resetFilters(perPage = this.itemsPerPage, search = "") {
            this.statusFilter = "";
            return this.fetchMembers(1, perPage, search);
        },
    },
});