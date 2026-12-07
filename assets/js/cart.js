document.addEventListener("DOMContentLoaded", function () {

    console.log("cart.js loaded");

    const forms = document.querySelectorAll(".update-cart-form");

    forms.forEach(function(form) {

        const buttons = form.querySelectorAll("button");

        buttons.forEach(function(button) {

            button.addEventListener("click", function(event) {

                event.preventDefault();

                const formData = new FormData();

                formData.append(
                    "cart_item_id",
                    form.querySelector('[name="cart_item_id"]').value
                );

                formData.append(
                    "action",
                    button.value
                );

                fetch("update.php", {
                    method: "POST",
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    console.log(data);

                    if (data.success)
                    {
                        location.reload();
                    }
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

                });

            });

        });

    });

});