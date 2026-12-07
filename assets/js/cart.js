document.addEventListener("DOMContentLoaded", function () {

    console.log("SarawakMart Cart JS loaded");

    const forms = document.querySelectorAll(".update-cart-form");

    let isUpdating = false;

    // ========================================
    // Remove Confirmation Modal
    // ========================================

    const modalElement = document.getElementById("removeCartModal");

    const removeProductName =
        document.getElementById("removeProductName");

    const confirmRemoveBtn =
        document.getElementById("confirmRemoveBtn");

    const removeModal = modalElement
        ? new bootstrap.Modal(modalElement)
        : null;

    let pendingRemoveForm = null;


    // ========================================
    // Helper Functions
    // ========================================

    // Format currency
    function formatCurrency(amount) {

        return "RM " + Number(amount).toLocaleString("en-MY", {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });

    }

    // Update element text
    function updateText(selector, value) {

        const element = document.querySelector(selector);

        if (element) {
            element.textContent = value;
        }

    }

    // Display item message
    function showMessage(card, message) {

        const messageBox =
            card?.querySelector(".item-message") ||
            document.getElementById("cart-message");

        if (!messageBox) return;

        const alert = document.createElement("div");

        alert.className = "alert alert-warning mt-2 mb-0";
        alert.textContent = message;

        messageBox.replaceChildren(alert);

        setTimeout(function () {
            alert.remove();
        }, 3000);

    }

    // Update navbar cart count
    function updateNavbarCart(quantity) {

        const cartCount =
            document.getElementById("navbarCartCount");

        if (cartCount) {
            cartCount.textContent = quantity;
        }

    }

    // Update order summary
    function updateSummary(data) {

        const totalProducts = Number(data.total_products);

        updateText(
            "#summary-product-count",
            totalProducts
        );

        updateText(
            "#summary-total-quantity",
            data.total_quantity
        );

        updateText(
            "#summary-subtotal",
            formatCurrency(data.cart_total)
        );

        updateText(
            "#summary-total",
            formatCurrency(data.cart_total)
        );

        updateText(
            ".cart-product-count",
            totalProducts +
            (totalProducts === 1 ? " product" : " products")
        );

        updateNavbarCart(data.total_quantity);

    }


    // ========================================
    // Shared AJAX Cart Request
    // ========================================

    async function sendCartRequest(form, formData, card) {

        if (isUpdating) return;

        isUpdating = true;

        // Prevent repeated requests
        const allButtons = document.querySelectorAll(
            ".update-cart-form button, .cart-remove-btn"
        );

        const buttonStates = Array.from(allButtons).map(btn => ({
            button: btn,
            disabled: btn.disabled
        }));

        allButtons.forEach(function (btn) {
            btn.disabled = true;
        });

        if (confirmRemoveBtn) {
            confirmRemoveBtn.disabled = true;
        }

        try {

            const response = await fetch(
                form.getAttribute("action"),
                {
                    method: "POST",

                    headers: {
                        "X-Requested-With": "XMLHttpRequest",
                        "Accept": "application/json"
                    },

                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    console.log(data);

                    if (data.success)
                    {
                        location.reload();
                    }

                showMessage(
                    card,
                    data.message || "Unable to update cart."
                );

                return;

            }

            // Remove product from the page
            if (data.removed) {

                card.remove();

            } else {

                // Update product quantity
                const quantityElement =
                    card.querySelector(".cart-quantity");

                if (quantityElement) {
                    quantityElement.textContent = data.quantity;
                }

                // Update product subtotal
                const subtotalElement =
                    card.querySelector(".cart-subtotal-value");

                if (subtotalElement) {

                    subtotalElement.textContent =
                        formatCurrency(data.subtotal);

                }

            }

            // Update summary and navbar
            updateSummary(data);

            // Display empty cart page
            if (Number(data.total_products) === 0) {

                location.reload();

            }

        } catch (error) {
=======
                    else
                    {
                        const card =
                            button.closest('.cart-item-card');

                        const messageBox =
                            card.querySelector('.item-message');

                        messageBox.innerHTML = `
                            <div class="alert alert-warning mt-2">
                                ${data.message}
                            </div>
                        `;

                        setTimeout(() => {
                            messageBox.innerHTML = '';
                        }, 3000);
                    }

            console.error("Cart request error:", error);

            showMessage(
                card,
                "Unable to update cart. Please refresh and try again."
            );

        } finally {

            isUpdating = false;

            buttonStates.forEach(function (state) {

                state.button.disabled = state.disabled;

            });

            if (confirmRemoveBtn) {
                confirmRemoveBtn.disabled = false;
            }

        }

    }


    // ========================================
    // Remove Confirmation
    // ========================================

    function showRemoveConfirmation(card) {

        if (isUpdating || !card || !removeModal) return;

        const productName =
            card.querySelector(".cart-product-name");

        pendingRemoveForm = card.querySelector(
            'form[action="remove.php"]'
        );

        if (!pendingRemoveForm) return;

        removeProductName.textContent = productName
            ? productName.textContent.trim()
            : "this product";

        removeModal.show();

    }


    // ========================================
    // Handle Trash Button
    // ========================================

    document.querySelectorAll(
        'form[action="remove.php"]'
    ).forEach(function (form) {

        form.addEventListener("submit", function (event) {

            event.preventDefault();

            const card = form.closest(".cart-item-card");

            showRemoveConfirmation(card);

        });

    });


    // ========================================
    // Confirm AJAX Product Removal
    // ========================================

    if (confirmRemoveBtn) {

        confirmRemoveBtn.addEventListener(
            "click",
            async function () {

                if (!pendingRemoveForm || isUpdating) return;

                const form = pendingRemoveForm;

                const card = form.closest(".cart-item-card");

                const formData = new FormData(form);

                pendingRemoveForm = null;

                // Close confirmation modal
                removeModal.hide();

                // Remove product using AJAX
                await sendCartRequest(
                    form,
                    formData,
                    card
                );

            }
        );

    }


    // Reset pending removal when modal closes
    if (modalElement) {

        modalElement.addEventListener(
            "hidden.bs.modal",
            function () {

                pendingRemoveForm = null;

                if (confirmRemoveBtn && !isUpdating) {
                    confirmRemoveBtn.disabled = false;
                }

            }
        );

    }


    // ========================================
    // Handle Quantity Updates
    // ========================================

    forms.forEach(function (form) {

        form.addEventListener(
            "submit",
            async function (event) {

                event.preventDefault();

                if (isUpdating) return;

                const button = event.submitter;

                if (!button) return;

                const card = form.closest(".cart-item-card");

                const currentQuantity = Number(
                    card.querySelector(".cart-quantity")
                        .textContent.trim()
                );

                // Confirm before reducing quantity to zero
                if (
                    button.value === "decrease" &&
                    currentQuantity <= 1
                ) {

                    showRemoveConfirmation(card);

                    return;

                }

                const formData = new FormData(form);

                formData.set("action", button.value);

                // Update quantity using AJAX
                await sendCartRequest(
                    form,
                    formData,
                    card
                );

            }
        );

    });

});