jQuery(document).ready(function($) {
    // Tab switching
    $('.aidai-tab').on('click', function() {
        $('.aidai-tab').removeClass('active');
        $(this).addClass('active');
        $('#aidai_gen_type').val($(this).data('type'));
    });

    // Generate content
    $('#aidai_generate_btn').on('click', function() {
        var keyword = $('#aidai_keyword').val().trim();
        var type = $('#aidai_gen_type').val();

        if (!keyword) {
            alert('Please enter keywords');
            return;
        }

        var $btn = $(this);
        $btn.prop('disabled', true).text('Generating...');

        $.ajax({
            url: aidai_ajax.url,
            type: 'POST',
            data: {
                action: 'aidai_generate_content',
                nonce: aidai_ajax.nonce,
                keyword: keyword,
                type: type
            },
            success: function(response) {
                $btn.prop('disabled', false).text('\u{1F680} Generate Content');

                if (response.success) {
                    $('#aidai_result').text(response.data.content).show();
                    $('#aidai_insert_btn').show();
                } else {
                    alert('Generation failed: ' + response.data);
                }
            },
            error: function() {
                $btn.prop('disabled', false).text('\u{1F680} Generate Content');
                alert('Request error, please try again');
            }
        });
    });

    // Insert into post
    $('#aidai_insert_btn').on('click', function() {
        var content = $('#aidai_result').text();
        var type = $('#aidai_gen_type').val();

        if (type === 'title') {
            $('#title').val(content);
        } else if (type === 'content') {
            if (typeof tinymce !== 'undefined' && tinymce.get('content')) {
                tinymce.get('content').execCommand('mceInsertContent', false, content);
            } else {
                $('#content').val($('#content').val() + '\n\n' + content);
            }
        } else if (type === 'summary') {
            var excerptField = $('#excerpt');
            if (excerptField.length) {
                excerptField.val(content);
            } else {
                alert('No excerpt field available. Please copy the content into the "Excerpt" field manually.');
            }
        }

        alert('Inserted! Please check the post content.');
    });
});
