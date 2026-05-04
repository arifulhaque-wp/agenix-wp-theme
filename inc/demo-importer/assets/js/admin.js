jQuery(function($){
    $('#agenix-import-demo-1').on('click', function(e){
        e.preventDefault();
        var demo = $(this).data('demo');
        var $btn = $(this);
        $btn.prop('disabled', true).text('Importing...');
        $.post(agenixDi.ajax_url, {
            action: 'agenix_di_import_demo',
            demo: demo,
            nonce: agenixDi.nonce
        }, function(resp){
            if ( resp.success ) {
                $('#agenix-di-import-log').html('<div class="notice notice-success"><p>' + resp.data + '</p></div>');
            } else {
                $('#agenix-di-import-log').html('<div class="notice notice-error"><p>' + resp.data + '</p></div>');
            }
            $btn.prop('disabled', false).text('Import Demo 1');
        }).fail(function(xhr){
            $('#agenix-di-import-log').html('<div class="notice notice-error"><p>AJAX error</p></div>');
            $btn.prop('disabled', false).text('Import Demo 1');
        });
    });

    // Simple upload button handler (optional)
    $(document).on('click', '.agenix-di-upload-logo', function(e){
        e.preventDefault();
        alert('Logo upload button clicked — implement media uploader here.');
    });
});
