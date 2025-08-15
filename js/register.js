$(function () {
    $("#registerBtn").on("click", function () {
        const payload = {
            name: $("#name").val().trim(),
            email: $("#email").val().trim(),
            password: $("#password").val()
        };
        if (!payload.name || !payload.email || payload.password.length < 8) {
            return $("#msg").html('<div class="alert alert-warning">Fill all fields (password ≥ 8 chars).</div>');
        }
        $.ajax({
            url: "./php/register.php",
            method: "POST",
            contentType: "application/json",
            data: JSON.stringify(payload),
            success: function (res) {
                $("#msg").html('<div class="alert alert-success">Registered! Redirecting to login…</div>');
                setTimeout(() => location.href = "./login.html", 1200);
            },
            error: function (xhr) {
                const t = xhr.responseJSON?.error || "Registration failed";
                $("#msg").html(`<div class="alert alert-danger">${t}</div>`);
            }
        });
    });
});
