import { defineStore } from "pinia";
import api from "../api/api";

export const useUserStore = defineStore("userStore", {
        state: () => ({
        users: [],
        currentPage: 1,
        itemsPerPage: 10,
        lastPage: 1,
        totalItems: 0,
        statusFilter: "",
        currentAbortController: null,
        loading: false,
        errors: null,
    }),
    actions: {
        async fetchUsers(
            page = 1,
            perPage = 10,
            search = "",
            role = "",
            status = "",
        ) {
            this.loading = true;
            this.errors = null;

            // Clear ongoing request before starting a new one
            if (this.currentAbortController) {
                this.currentAbortController.abort();
            }

            // Initializing a new abort controller for the new request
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
                const payload = res.data;
                console.log("Fetched users:", payload);

                // Update only if the request wasn't aborted
                if (!controller.signal.aborted) {
                    // Unpack arrays uniformly supporting root arrays, nested resources, or raw page blocks
                    this.users =
                        payload.data || (Array.isArray(payload) ? payload : []);

                    // Determine if meta keys are nested (API Resource) or flat root-level parameters (Raw Pagination)
                    const paginationSource = payload.meta || payload;

                    // Fall back gracefully to local default variables if values are missing
                    this.currentPage = paginationSource.current_page || page;
                    this.itemsPerPage = paginationSource.per_page || perPage;
                    this.lastPage = paginationSource.last_page || 1;
                    this.totalItems = paginationSource.total || 0;
                    this.statusFilter = status;

                    // Clean up controller reference on successful completion
                    if (this.currentAbortController === controller) {
                        this.currentAbortController = null;
                    }
                }
            } catch (err) {
                if (
                    err.name === "AbortError" ||
                    err.name === "CanceledError" ||
                    api.isCancel?.(err)
                ) {
                    console.log("Users fetch request safely aborted.");
                    return; // Graceful exit
                }

                // Handle backend/network errors
                const errMsg =
                    err.response?.data?.message || "Failed to load users.";
                this.errors = errMsg;
                throw err;
            } finally {
                // Only set loading to false if this is the active request tracking execution
                if (
                    this.currentAbortController === controller ||
                    this.currentAbortController === null
                ) {
                    this.loading = false;
                }
            }
        },

        async addUser(userData) {
            this.loading = true;
            this.errors = null; //clear previous error

            try {
                const res = await api.post("/users", userData);
                this.users.push(res.data.user); // Update UI instantly

                console.log("User added successfully:", res.data.user);

                return {
                    success: true,
                    message: res.data.message,
                };
            } catch (err) {
                this.errors = err.response?.data?.error || err.response?.data?.message || null;
                console.error("Failed to add user:", err);
                return {
                    success: false,
                    message: err.response?.data?.message,
                };
            } finally {
                this.loading = false;
            }
        },

        async updateUser(id, userData) {
            this.loading = true;
            this.errors = null;
            try {
                const res = await api.put(`/users/${id}`, userData);

                //find the index of the user
                const index = this.users.findIndex((user) => user.id === id);

                //check if it successully found the user
                if (index !== -1) {
                    this.users[index] = res.data.user || res.data; //swap the old data from the new data
                }

                return { success: true };
            } catch (error) {
                this.errors = error.response?.data?.error || error.response?.data?.message;
                return { success: false };
            } finally {
                this.loading = false;
            }
        },

        // async deleteUser(id) {
        //     if (!confirm("Are you sure?")) {
        //         return;
        //     }

        //     try {
        //         await api.delete(`/users/${id}`);

        //         //remove user from local state
        //         this.users = this.users.filter((user) => user.id !== id);
        //     } catch (error) {
        //         console.log(error);
        //         alert("Failed to delete user");
        //     }
        // },

        async toggleUserStatus(id) {
            if (!confirm("Are you sure?")) {
                return;
            }

            this.loading = true;
            this.errors = null; //clear previous error

            try {
                await api.put(`/users/${id}/toggle-status`);

                //update the user status in local state
                const index = this.users.findIndex((user) => user.id === id);
                if (index !== -1) {
                    this.users[index].status =
                        this.users[index].status === "active"
                            ? "deactivated"
                            : "active";
                }

                return { success: true };
            } catch (error) {
                this.errors = error.response?.data?.error || error.response?.data?.message;
                console.error("Failed to toggle user status:", error);
                return { success: false };
            } finally {
                this.loading = false;
            }
        },
    },
});
