import { defineStore } from "pinia";
import api from "../api/api";

export const useMemberStore = defineStore("memberStore", {
    state: () => ({
        members: [],
        loading: false,
        errors: null, // Holds validation arrays or global strings
        currentPage: 1,
        itemsPerPage: 10,
        lastPage: 1, // For disabling next button when on the last page
        totalItems: 0,
        statusFilter: "", // 'active', 'expiring_soon', 'expired'
        currentAbortController: null, // To manage request cancellation
        qrLoading: false,
        qrData: null,
        adjustingDays: false,
    }),

    actions: {
        // Centralized helper to extract a resource uniformly
        unpackResource(response) {
            return (
                response.data?.data || response.data?.member || response.data
            );
        },

        // Centralized error handler to map backend anomalies cleanly
        handleError(err, fallbackMessage) {
            console.error(`Store Error [${fallbackMessage}]:`, err);
            const serverMessage =
                err.response?.data?.error || err.response?.data?.message;
            this.errors = err.response?.data?.errors || {
                message: serverMessage || fallbackMessage,
            };
            return serverMessage || fallbackMessage;
        },

        /* 
            STANDARD CRUD OPERATION END POINTS
        */

        async fetchMembers(page = 1, perPage = 10, search = "") {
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
                const res = await api.get("/members", {
                    params: {
                        page,
                        per_page: perPage,
                        search,
                        status: this.statusFilter, // Send status filter to Laravel backen
                    },
                    signal: controller.signal,
                });

                const payload = res.data;
                console.log("API Response:", payload); // Debugging log

                // Update only if the request wasn't aborted
                if (!controller.signal.aborted) {
                    // Unpack arrays uniformly supporting root arrays, nested resources, or raw page blocks
                    this.members =
                        payload.data || (Array.isArray(payload) ? payload : []);

                    // Determine if meta keys are nested (API Resource) or flat root-level parameters (Raw Pagination)
                    const paginationSource = payload.meta || payload;

                    // Fall back gracefully to local default variables if values are missing
                    this.currentPage = paginationSource.current_page || page;
                    this.itemsPerPage = paginationSource.per_page || perPage;
                    this.lastPage = paginationSource.last_page || 1;
                    this.totalItems = paginationSource.total || 0;

                    // Clean up controller reference on successful completion
                    if (this.currentAbortController === controller) {
                        this.currentAbortController = null;
                    }
                }
            } catch (err) {
                // FIXED: Changed 'error' references to 'err' matching catch signature
                if (
                    err.name === "AbortError" ||
                    err.name === "CanceledError" ||
                    api.isCancel?.(err)
                ) {
                    console.log("Members fetch request safely aborted.");
                    return; // Graceful exit
                }

                // Handle backend/network errors
                const errMsg =
                    err.response?.data?.message || "Failed to load members.";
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

        setStatusFilter(status) {
            this.statusFilter = status;
            this.fetchMembers(1); // Reset to page 1 when changing filter
        },

        async addMember(memberData) {
            this.loading = true;
            this.errors = null;
            try {
                const res = await api.post("/members", memberData);
                const newMember = this.unpackResource(res);

                this.members.push(newMember);
                return { success: true };
            } catch (err) {
                const message = this.handleError(err, "Create error occurred");
                return { success: false, message };
            } finally {
                this.loading = false;
            }
        },

        async updateMember(id, memberData) {
            this.loading = true;
            this.errors = null;
            try {
                const res = await api.put(`/members/${id}`, memberData);
                const updatedMember = this.unpackResource(res);

                this.updateLocalState(id, updatedMember);
                return { success: true };
            } catch (err) {
                const message = this.handleError(err, "Update error occurred");
                return { success: false, message };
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
                return { success: true };
            } catch (err) {
                const message = this.handleError(err, "Renewal error occurred");
                return { success: false, message };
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
                    status: err.response?.status ?? null,
                };
            } finally {
                this.adjustingDays = false;
            }
        },

        updateLocalState(id, updatedMember) {
            const index = this.members.findIndex((m) => m.id === id);
            if (index !== -1) {
                this.members.splice(index, 1, updatedMember);
            }
        },

        /* 
            QR CODE ACTIONS
        */

        //  Fetch Member QR Code (for viewing / printing modal)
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
                return { success: false, message };
            } finally {
                this.qrLoading = false;
            }
        },

        // Regenerate Member QR Token
        async regenerateMemberQrToken(id) {
            this.qrLoading = true;
            this.errors = null;
            try {
                const res = await api.post(`/members/${id}/regenerate-qr`);
                const updatedMember = this.unpackResource(res);

                // Update the member record in local store array
                this.updateLocalState(id, updatedMember);

                // Update current active qrData if modal is open
                this.qrData = updatedMember;

                return { success: true, data: updatedMember };
            } catch (err) {
                const message = this.handleError(
                    err,
                    "Failed to regenerate QR code token.",
                );
                return { success: false, message };
            } finally {
                this.qrLoading = false;
            }
        },

        //send QR code to member email
        async sendQrCodeEmail(id) {
            this.loading = true;

            try {
                const response = await api.post(`/members/${id}/send-qr-email`);
                return {
                    success: true,
                    message:
                        response.data.message || "Email sent successfully!",
                };
            } catch (error) {
                const message = this.handleError(
                    error,
                    "Failed to send QR code email.",
                );
                return {
                    success: false,
                    message: message || "Failed to send email.",
                };
            } finally {
                this.loading = false;
            }
        },

        //  Clear QR state when closing the modal
        clearQrData() {
            this.qrData = null;
            this.qrLoading = false;
        },

        resetFilters() {
            this.statusFilter = "";
            this.fetchMembers(1);
        },
    },
});
