document.addEventListener("DOMContentLoaded", () => {

    const script = document.querySelector(
        "script[data-status-url]"
    );

    const statusUrl = script.dataset.statusUrl;
    const completeUrl = script.dataset.completeUrl;

    const title = document.getElementById("pending-title");
    const description = document.getElementById("pending-description");
    const badge = document.getElementById("status-badge");
    const statusText = document.getElementById("status-text");
    const checkingMessage = document.getElementById("checking-message");
    const redirectNote = document.getElementById("redirect-note");
    const spinner = document.querySelector(".loading-spinner");

    let stopped = false;

    // ==========================================
    // SESSION EXPIRED
    // ==========================================

    function showExpired() {

        stopped = true;

        title.textContent = "Session Expired";

        description.textContent =
            "Please sign in again to check your account status.";

        checkingMessage.textContent =
            "Your verification session has ended.";

        if (spinner) {
            spinner.hidden = true;
        }

        if (redirectNote) {
            redirectNote.hidden = true;
        }
    }

    // ==========================================
    // COMPLETE AUTOMATIC LOGIN
    // ==========================================

    async function completeLogin() {

        const response = await window.campusCsrf.post(completeUrl, new FormData());

        if (!response.ok) {
            throw new Error("Unable to complete verification.");
        }

        const data = await response.json();

        if (data.status !== "approved" || !data.redirect) {
            throw new Error("Invalid verification response.");
        }

        const destination = new URL(
            data.redirect,
            window.location.origin
        );

        if (destination.origin !== window.location.origin) {
            throw new Error("Invalid redirect destination.");
        }

        window.location.replace(destination.href);
    }

    // ==========================================
    // APPROVED ACCOUNT
    // ==========================================

    async function showApproved() {

        stopped = true;

        badge.classList.remove("pending", "rejected");
        badge.classList.add("approved");

        statusText.textContent = "Approved";

        title.textContent = "Account Approved!";

        description.textContent =
            "Your account has been successfully verified. Welcome to Univentory!";

        checkingMessage.textContent =
            "Preparing your homepage...";

        if (redirectNote) {
            redirectNote.hidden = false;
        }

        await new Promise(resolve => setTimeout(resolve, 1500));

        try {

            await completeLogin();

        } catch (error) {

            checkingMessage.textContent =
                "Your account is approved. Please sign in again to continue.";

            if (spinner) {
                spinner.hidden = true;
            }

            if (redirectNote) {
                redirectNote.hidden = true;
            }
        }
    }

    // ==========================================
    // REJECTED ACCOUNT
    // ==========================================

    function showRejected() {

        stopped = true;

        badge.classList.remove("pending", "approved");
        badge.classList.add("rejected");

        statusText.textContent = "Rejected";

        title.textContent = "Verification Unsuccessful";

        description.textContent =
            "Your account could not be verified. Please contact the administrator for assistance.";

        checkingMessage.textContent =
            "Your registration has been reviewed.";

        if (spinner) {
            spinner.hidden = true;
        }

        if (redirectNote) {
            redirectNote.hidden = true;
        }
    }

    // ==========================================
    // CHECK ACCOUNT STATUS
    // ==========================================

    async function checkStatus() {

        if (stopped) return;

        try {

            const response = await fetch(statusUrl, {
                method: "GET",
                credentials: "same-origin",
                cache: "no-store",
                headers: {
                    "Accept": "application/json",
                    "X-Requested-With": "XMLHttpRequest"
                }
            });

            if (response.status === 401) {

                showExpired();
                return;
            }

            if (!response.ok) {
                throw new Error("Unable to check account status.");
            }

            const data = await response.json();

            if (data.status === "approved") {

                await showApproved();

            } else if (data.status === "rejected") {

                showRejected();

            } else if (data.status === "pending") {

                checkingMessage.textContent =
                    "Waiting for administrator approval...";

            } else {

                throw new Error("Unexpected account status.");
            }

        } catch (error) {

            checkingMessage.textContent =
                "Unable to check status. Retrying shortly...";

        } finally {

            if (!stopped) {
                setTimeout(checkStatus, 5000);
            }
        }
    }

    checkStatus();

});
