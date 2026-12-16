import { defineStore } from "pinia";
import api from "../api/api";

export const useUserStore = defineStore("userStore", {
    state: () => ({
        users: [],
        currentPage: 1,
        itemsPerPage: 10,
        lastPage: 1, // For disabling next button when on the last page
        totalItems: 0,
        statusFilter: "", // 'active', 'deactivated'
        loading: false,
        errors: null,
    }),
    actions: {
        async fetchUsers(page = 1, perPage = 10, search = "", role = "") {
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
                    },
                    signal: controller.signa,
                });
                this.users = res.data;
            } catch (err) {
                this.errors = err.response.data;
            } finally {
                this.loading = false;
            }
        },

        async addUser(userData) {
            this.loading = true;
            this.error = null; //clear previous error

            try {
                const res = await api.post("/users", userData);
                this.users.push(res.data.user); // Update UI instantly

                console.log("User added successfully:", res.data.user);

                return {
                    success: true,
                    message: res.data.message,
                };
            } catch (err) {
                this.error = err.response?.data?.errors || null;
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
            try {
                const res = await api.put(`/users/${id}`, userData);

                //find the index of the user
                const index = this.users.findIndex((user) => user.id === id);

                //check if it successully found the user
                if (index !== -1) {
                    this.users[index] = res.data; //swap the old data from the new data
                }

                return { success: true };
            } catch (error) {
                this.errors = error.response?.data?.errors;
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
                this.errors = error.response?.data?.errors;
                console.error("Failed to toggle user status:", error);
                return { success: false };
            } finally {
                this.loading = false;
            }
        },
    },
});
