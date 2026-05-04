jQuery(function ($) {
    $(document).on("click", ".agenix-reveal-option", function (e) {
        e.preventDefault();
        var btn = $(this);
        var option = btn.data("option");
        if (!option) return;
        btn.prop("disabled", true).text("Revealing...");
        $.post(
            agenixAdmin.ajax_url,
            {
                action: "agenix_reveal_option",
                option: option,
                nonce: agenixAdmin.nonce,
            },
            function (res) {
                if (res.success) {
                    var html =
                        '<div class="agenix-revealed"><h4>Full value for ' +
                        option +
                        '</h4><pre style="white-space:pre-wrap;">' +
                        res.data.value +
                        "</pre></div>";
                    btn.closest(".agenix-option-summary").append(html);
                    btn.remove();
                } else {
                    alert(
                        "Error: " +
                        (res.data && res.data.message ? res.data.message : "Unknown"),
                    );
                    btn.prop("disabled", false).text("Reveal (admin only)");
                }
            },
            "json",
        ).fail(function () {
            alert("AJAX error");
            btn.prop("disabled", false).text("Reveal (admin only)");
        });
    });
});
