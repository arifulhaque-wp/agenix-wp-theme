// jQuery(function ($) {
//     var $form = $('#agenix-demo-import-form');
//     var $fileInput = $('#agenix_demo_upload');
//     var $startBtn = $('#agenix-start-import');
//     var $status = $('#agenix-import-status');
//     var $log = $('#agenix-import-log');

//     if ($form.length === 0) {
//         console.error('Agenix Importer: form #agenix-demo-import-form not found.');
//         return;
//     }

//     $form.on('submit', function (e) {
//         e.preventDefault();

//         var fd = new FormData();

//         // Append serialized fields
//         var fields = $form.serializeArray();
//         $.each(fields, function (i, f) {
//             fd.append(f.name, f.value);
//         });

//         // Append file if present (use the exact name attribute)
//         if ($fileInput.length && $fileInput[0] && $fileInput[0].files && $fileInput[0].files.length) {
//             // Ensure name attribute exists and matches server expectation
//             var fieldName = $fileInput.attr('name') || 'agenix_demo_upload';
//             fd.append(fieldName, $fileInput[0].files[0]);
//         }

//         $startBtn.prop('disabled', true);
//         $status.text('Uploading demo zip...');
//         $log.text('');

//         $.ajax({
//             url: ajaxurl,
//             method: 'POST',
//             data: fd,
//             processData: false,
//             contentType: false,
//             xhr: function () {
//                 var xhr = new window.XMLHttpRequest();
//                 xhr.upload.addEventListener('progress', function (evt) {
//                     if (evt.lengthComputable) {
//                         var percent = Math.round((evt.loaded / evt.total) * 100);
//                         $status.text('Upload: ' + percent + '%');
//                     }
//                 }, false);
//                 return xhr;
//             },
//             success: function (res) {
//                 $startBtn.prop('disabled', false);
//                 if (res && res.success) {
//                     $status.text('Import finished');
//                     var msg = res.data && res.data.message ? res.data.message : 'Import completed.';
//                     var logs = res.data && res.data.log ? res.data.log : [];
//                     var out = msg + "\n\n" + logs.join("\n");
//                     $log.text(out);
//                     console.log('Agenix Importer success', res);
//                 } else {
//                     $status.text('Import failed');
//                     var err = res && res.data && res.data.message ? res.data.message : 'Unknown error';
//                     var logs = res && res.data && res.data.log ? res.data.log : [];
//                     $log.text(err + "\n\n" + logs.join("\n"));
//                     console.warn('Agenix Importer error', res);
//                 }
//             },
//             error: function (xhr, textStatus, err) {
//                 $startBtn.prop('disabled', false);
//                 $status.text('AJAX error');
//                 $log.text('AJAX error: ' + textStatus + ' ' + (err || ''));
//                 console.error('Agenix Importer AJAX error', xhr, textStatus, err);
//             }
//         });
//     });

//     $(document).on('change', 'input[name="agenix_demo_choice"]', function () {
//         if ($fileInput.length) $fileInput.val('');
//     });
//     if ($fileInput.length) {
//         $fileInput.on('change', function () {
//             $('input[name="agenix_demo_choice"]').prop('checked', false);
//         });
//     }
// });


// it is working for select options but not for file upload, so I have commented the required attribute from radio button and added some checks in js for file input. Please check and let me know if you need any changes.

// jQuery(function ($) {
//     // Cache selectors
//     var $form = $("#agenix-demo-import-form");
//     var $fileInput = $("#agenix_demo_upload");
//     var $startBtn = $("#agenix-start-import");
//     var $status = $("#agenix-import-status");
//     var $log = $("#agenix-import-log");

//     if ($form.length === 0) {
//         console.error("Agenix Importer: form #agenix-demo-import-form not found.");
//         return;
//     }

//     // Submit handler
//     $form.on("submit", function (e) {
//         e.preventDefault();

//         // Ensure file input exists before accessing files
//         if ($fileInput.length && $fileInput[0] && $fileInput[0].files) {
//             // optional: check file size/type here
//         }

//         // Build FormData safely
//         var fd = new FormData();

//         // Append nonce and action fields from the form (safer than hardcoding)
//         var formFields = $form.serializeArray();
//         $.each(formFields, function (i, field) {
//             fd.append(field.name, field.value);
//         });

//         // Append file if present
//         if (
//             $fileInput.length &&
//             $fileInput[0] &&
//             $fileInput[0].files &&
//             $fileInput[0].files.length
//         ) {
//             fd.append($fileInput.attr("name"), $fileInput[0].files[0]);
//         }

//         // Disable UI
//         $startBtn.prop("disabled", true);
//         $status.text("Uploading...");
//         $log.text("");

//         $.ajax({
//             url: ajaxurl,
//             method: "POST",
//             data: fd,
//             processData: false,
//             contentType: false,
//             xhr: function () {
//                 var xhr = new window.XMLHttpRequest();
//                 xhr.upload.addEventListener(
//                     "progress",
//                     function (evt) {
//                         if (evt.lengthComputable) {
//                             var percent = Math.round((evt.loaded / evt.total) * 100);
//                             $status.text("Upload: " + percent + "%");
//                         }
//                     },
//                     false,
//                 );
//                 return xhr;
//             },
//             success: function (res) {
//                 $startBtn.prop("disabled", false);
//                 if (res && res.success) {
//                     $status.text("Import finished");
//                     $log.text(
//                         res.data && res.data.message
//                             ? res.data.message
//                             : "Import completed.",
//                     );
//                 } else {
//                     $status.text("Import failed");
//                     var msg =
//                         res && res.data && res.data.message
//                             ? res.data.message
//                             : "Unknown error";
//                     $log.text(msg);
//                     console.warn("Agenix Importer response:", res);
//                 }
//             },
//             error: function (xhr, textStatus, err) {
//                 $startBtn.prop("disabled", false);
//                 $status.text("AJAX error");
//                 $log.text("AJAX error: " + textStatus + " " + (err || ""));
//                 console.error("Agenix Importer AJAX error", xhr, textStatus, err);
//             },
//         });
//     });

//     // Keep UI consistent when switching demo selection / upload
//     $(document).on("change", 'input[name="agenix_demo_choice"]', function () {
//         if ($fileInput.length) $fileInput.val("");
//     });

//     if ($fileInput.length) {
//         $fileInput.on("change", function () {
//             $('input[name="agenix_demo_choice"]').prop("checked", false);
//         });
//     }
// });


// new code for upload zip or select demo from url, also added license verification code. Please check and let me know if you need any changes.

jQuery(function ($) {
    var $form = $("#agenix-demo-import-form");
    var $fileInput = $("#agenix_demo_upload");
    var $startBtn = $("#agenix-start-import");
    var $status = $("#agenix-import-status");
    var $log = $("#agenix-import-log");
    var $radioChoices = $('input[name="agenix_demo_choice"]');

    if ($form.length === 0) {
        console.error("Agenix Importer: form #agenix-demo-import-form not found.");
        return;
    }

    // Submit handler
    $form.on("submit", function (e) {
        e.preventDefault();

        // Validation: require either a radio choice OR a file upload
        var radioSelected = $radioChoices.is(":checked");
        var fileSelected =
            $fileInput.length &&
            $fileInput[0] &&
            $fileInput[0].files &&
            $fileInput[0].files.length > 0;

        if (!radioSelected && !fileSelected) {
            $status.text("Please select a demo or upload a ZIP.");
            return;
        }

        var fd = new FormData();

        // Append serialized fields
        var formFields = $form.serializeArray();
        $.each(formFields, function (i, field) {
            fd.append(field.name, field.value);
        });

        // Append file if present
        if (fileSelected) {
            fd.append($fileInput.attr("name"), $fileInput[0].files[0]);
        }

        $startBtn.prop("disabled", true);
        $status.text("Uploading...");
        $log.text("");

        $.ajax({
            url: ajaxurl,
            method: "POST",
            data: fd,
            processData: false,
            contentType: false,
            xhr: function () {
                var xhr = new window.XMLHttpRequest();
                xhr.upload.addEventListener(
                    "progress",
                    function (evt) {
                        if (evt.lengthComputable) {
                            var percent = Math.round((evt.loaded / evt.total) * 100);
                            $status.text("Upload: " + percent + "%");
                        }
                    },
                    false,
                );
                return xhr;
            },
            success: function (res) {
                $startBtn.prop("disabled", false);
                if (res && res.success) {
                    $status.text("Import finished");
                    var msg =
                        res.data && res.data.message
                            ? res.data.message
                            : "Import completed.";
                    var logs = res.data && res.data.log ? res.data.log : [];
                    $log.text(msg + "\n\n" + logs.join("\n"));
                } else {
                    $status.text("Import failed");
                    var msg =
                        res && res.data && res.data.message
                            ? res.data.message
                            : "Unknown error";
                    var logs = res.data && res.data.log ? res.data.log : [];
                    $log.text(msg + "\n\n" + logs.join("\n"));
                    console.warn("Agenix Importer response:", res);
                }
            },
            error: function (xhr, textStatus, err) {
                $startBtn.prop("disabled", false);
                $status.text("AJAX error");
                $log.text("AJAX error: " + textStatus + " " + (err || ""));
                console.error("Agenix Importer AJAX error", xhr, textStatus, err);
            },
        });
    });

    // Keep UI consistent when switching demo selection / upload
    $(document).on("change", 'input[name="agenix_demo_choice"]', function () {
        if ($fileInput.length) $fileInput.val("");
    });
    if ($fileInput.length) {
        $fileInput.on("change", function () {
            $radioChoices.prop("checked", false);
        });
    }
});



// jQuery(function($){
//     var $start = $('#agenix-start-import');
//     var $cancel = $('#agenix-cancel-import');
//     var $log = $('#agenix-import-log');
//     var $verify = $('#agenix_verify_license');
//     var $status = $('#agenix_license_status');

//     function log(msg, type) {
//         var cls = type ? 'log-' + type : 'log-info';
//         $log.append('<div class="' + cls + '">' + msg + '</div>');
//         $log.scrollTop($log[0].scrollHeight);
//     }

//     $verify.on('click', function(e){
//         e.preventDefault();
//         var email = $('#agenix_user_email').val();
//         var key = $('#agenix_license_key').val();
//         $status.text('Verifying...');
//         $.post(agenixImporter.ajax_url, {
//             action: 'agenix_verify_license',
//             nonce: agenixImporter.verify_nonce,
//             email: email,
//             license: key
//         }).done(function(resp){
//             if ( resp.success && resp.data && resp.data.valid ) {
//                 $status.html('<span style="color:green">Verified</span>');
//                 log('License verified', 'success');
//             } else {
//                 $status.html('<span style="color:red">Invalid</span>');
//                 log('License invalid', 'error');
//             }
//         }).fail(function(){
//             $status.html('<span style="color:red">Error</span>');
//             log('License verification failed', 'error');
//         });
//     });

//     function ajaxImport(formData, onDone, onFail) {
//         $.ajax({
//             url: agenixImporter.ajax_url,
//             method: 'POST',
//             data: formData,
//             processData: false,
//             contentType: false,
//             xhr: function(){
//                 var xhr = $.ajaxSettings.xhr();
//                 if (xhr.upload) {
//                     xhr.upload.addEventListener('progress', function(e){
//                         if (e.lengthComputable) {
//                             var pct = Math.round((e.loaded / e.total) * 100);
//                             log('Upload: ' + pct + '%');
//                         }
//                     }, false);
//                 }
//                 return xhr;
//             }
//         }).done(function(resp){
//             onDone(resp);
//         }).fail(function(xhr){
//             if ( onFail ) onFail(xhr);
//         });
//     }

//     $start.on('click', function(e){
//         e.preventDefault();
//         $log.empty();
//         var file = $('#agenix_demo_upload')[0].files[0];
//         var url = $('#agenix_demo_url').val();
//         var data = new FormData();
//         data.append('action', 'agenix_do_import');
//         data.append('nonce', agenixImporter.import_nonce);
//         data.append('import_plugins', $('#agenix_import_plugins').is(':checked') ? 1 : 0);
//         data.append('import_theme', $('#agenix_import_theme').is(':checked') ? 1 : 0);
//         data.append('import_widgets', $('#agenix_import_widgets').is(':checked') ? 1 : 0);
//         data.append('import_media', $('#agenix_import_media').is(':checked') ? 1 : 0);
//         data.append('import_content', $('#agenix_import_content').is(':checked') ? 1 : 0);

//         console.log(file, url);

//         if ( file ) {
//             data.append('demo_zip', file);
//             log('Uploading demo zip...');
//             ajaxImport(data, function(resp){
//                 if ( resp.success ) {
//                     log('Import finished', 'success');
//                     if ( resp.data && resp.data.log ) {
//                         resp.data.log.forEach(function(line){ log(line); });
//                     }
//                 } else {
//                     log('Import failed: ' + (resp.data && resp.data.message ? resp.data.message : 'Unknown'), 'error');
//                 }
//             }, function(xhr){
//                 log('Import failed: ' + xhr.statusText, 'error');
//             });
//             return;
//         }

//         if ( url ) {
//             data.append('demo_url', url);
//             log('Fetching demo from URL...');
//             ajaxImport(data, function(resp){
//                 if ( resp.success ) {
//                     log('Import finished', 'success');
//                     if ( resp.data && resp.data.log ) {
//                         resp.data.log.forEach(function(line){ log(line); });
//                     }
//                 } else {
//                     log('Import failed: ' + (resp.data && resp.data.message ? resp.data.message : 'Unknown'), 'error');
//                 }
//             }, function(xhr){
//                 log('Import failed: ' + xhr.statusText, 'error');
//             });
//             return;
//         }

//         log('Please provide a demo zip or a remote URL.', 'error');
//     });

//     $cancel.on('click', function(e){
//         e.preventDefault();
//         $log.empty();
//         log('Import cancelled by user.', 'info');
//     });
// });


