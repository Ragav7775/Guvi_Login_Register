$(function () {
    $("#loginBtn").on("click", function () {
        const payload = {
            email: $("#email").val().trim(),
            password: $("#password").val()
        };
        if (!payload.email || !payload.password) {
            return $("#msg").html('<div class="alert alert-warning">Enter email and password.</div>');
        }
        $.ajax({
            url: "./php/login.php",
            method: "POST",
            contentType: "application/json",
            data: JSON.stringify(payload),
            success: function (res) {
                // Store only in localStorage (no PHP sessions)
                localStorage.setItem("sessionId", res.sessionId);
                localStorage.setItem("userId", String(res.userId));
                localStorage.setItem("name", res.name);
                location.href = "./profile.html";
            },
            error: function (xhr) {
                const t = xhr.responseJSON?.error || "Login failed";
                $("#msg").html(`<div class="alert alert-danger">${t}</div>`);
            }
        });
    });
});
