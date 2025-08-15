function getSess() {
    return localStorage.getItem("sessionId");
}

function requireAuth() {
    const s = getSess();
    if (!s) location.href = "./login.html";
    return s;
}

$(async function () {
    const sessionId = requireAuth();

    // Load existing profile
    $.ajax({
        url: "./php/profile.php",
        method: "GET",
        headers: { "X-Session-Id": sessionId },
        success: function (res) {
            $("#fullName").val(res.fullName || localStorage.getItem("name") || "");
            $("#age").val(res.age || "");
            $("#dob").val(res.dob || "");
            $("#contact").val(res.contact || "");
            $("#address").val(res.address || "");
        },
        error: function () {
            $("#msg").html('<div class="alert alert-warning">Could not load profile.</div>');
        }
    });

    // Save
    $("#saveBtn").on("click", function () {
        const data = {
            fullName: $("#fullName").val().trim(),
            age: Number($("#age").val()),
            dob: $("#dob").val(),
            contact: $("#contact").val().trim(),
            address: $("#address").val().trim()
        };
        $.ajax({
            url: "./php/profile.php",
            method: "POST",
            headers: { "X-Session-Id": sessionId },
            contentType: "application/json",
            data: JSON.stringify(data),
            success: () => $("#msg").html('<div class="alert alert-success">Saved!</div>'),
            error: (xhr) => {
                const t = xhr.responseJSON?.error || "Save failed";
                $("#msg").html(`<div class="alert alert-danger">${t}</div>`);
            }
        });
    });

    $("#logoutBtn").on("click", function () {
        // Client-only logout (clear localStorage), TTL will expire Redis session.
        localStorage.removeItem("sessionId");
        localStorage.removeItem("userId");
        localStorage.removeItem("name");
        location.href = "./login.html";
    });
});
