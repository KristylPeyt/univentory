document.addEventListener("DOMContentLoaded", function () {

    // ==========================================
    // SHOW / HIDE PASSWORD
    // ==========================================

    document.querySelectorAll(".toggle-password").forEach(button => {

        button.addEventListener("click", function () {

            const targetId = this.dataset.target;
            const passwordInput = document.getElementById(targetId);

            if (!passwordInput) return;

            const isHidden = passwordInput.type === "password";

            passwordInput.type = isHidden ? "text" : "password";

            this.textContent = isHidden ? "Hide" : "Show";

        });

    });


    // ==========================================
    // SCHOOL ID IMAGE PREVIEW
    // ==========================================

    function setupImagePreview(inputId, previewId, fileNameId) {

        const input = document.getElementById(inputId);
        const preview = document.getElementById(previewId);
        const fileName = document.getElementById(fileNameId);

        if (!input || !preview || !fileName) return;

        const uploadBox = input.closest(".upload-box");
        const defaultText = fileName.textContent.trim();

        let previewUrl = null;

        function clearPreview() {

            if (previewUrl) {
                URL.revokeObjectURL(previewUrl);
                previewUrl = null;
            }

            preview.removeAttribute("src");
            preview.hidden = true;

            fileName.textContent = defaultText;

            uploadBox.classList.remove("has-preview");

        }

        input.addEventListener("change", function () {

            clearPreview();
            input.setCustomValidity("");

            const file = this.files[0];

            if (!file) return;

            // Allowed image formats

            const allowedTypes = [
                "image/jpeg",
                "image/png"
            ];

            if (!allowedTypes.includes(file.type)) {

                input.value = "";

                input.setCustomValidity(
                    "Please select a JPG, JPEG or PNG image."
                );

                input.reportValidity();

                return;
            }

            // Maximum file size: 5 MB

            if (file.size > 5 * 1024 * 1024) {

                input.value = "";

                input.setCustomValidity(
                    "The image must not exceed 5 MB."
                );

                input.reportValidity();

                return;
            }

            // Display selected image

            previewUrl = URL.createObjectURL(file);

            preview.src = previewUrl;
            preview.hidden = false;

            fileName.textContent = file.name;

            uploadBox.classList.add("has-preview");

        });

    }


    // ==========================================
    // FRONT ID PREVIEW
    // ==========================================

    setupImagePreview(
        "school_id_front",
        "front-preview",
        "front-file-name"
    );


    // ==========================================
    // BACK ID PREVIEW
    // ==========================================

    setupImagePreview(
        "school_id_back",
        "back-preview",
        "back-file-name"
    );


    // ==========================================
    // PASSWORD VALIDATION
    // ==========================================
    
    const registerForm = document.querySelector(".register-content form");
    const password = document.getElementById("password");
    const confirmPassword = document.getElementById("confirm_password");
    
    if (registerForm && password && confirmPassword) {
    
        // Clear previous validation errors when typing.
        password.addEventListener("input", function () {
            password.setCustomValidity("");
            confirmPassword.setCustomValidity("");
        });
    
        confirmPassword.addEventListener("input", function () {
            confirmPassword.setCustomValidity("");
        });
    
        registerForm.addEventListener("submit", function (event) {
    
            if (password.value.length < 8) {
                event.preventDefault();
    
                password.setCustomValidity(
                    "Password must contain at least 8 characters."
                );
    
                password.reportValidity();
                return;
            }
    
            if (password.value !== confirmPassword.value) {
                event.preventDefault();
    
                confirmPassword.setCustomValidity(
                    "Passwords do not match."
                );
    
                confirmPassword.reportValidity();
                return;
            }
    
        });
    
    }

});