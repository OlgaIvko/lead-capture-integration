jQuery(document).ready(function($) {
    const form = $('#lcfForm');
    const submitBtn = form.find('.lcf-submit');
    const btnText = submitBtn.find('.lcf-btn-text');
    const spinner = submitBtn.find('.lcf-spinner');
    const responseDiv = $('#lcf_response');
    const charCount = $('.lcf-char-count');
    const messageField = $('#lcf_message');
    
    // Счетчик символов
    if (messageField.length) {
        messageField.on('input', function() {
            const length = $(this).val().length;
            charCount.text(length + '/500');
        });
    }
    
    // Отправка формы
    form.on('submit', function(e) {
        e.preventDefault();
        
        // Очистка предыдущих ошибок
        $('.lcf-error').text('');
        responseDiv.removeClass('lcf-success lcf-error-message').text('').hide();
        
        // Показать спиннер
        btnText.hide();
        spinner.show();
        submitBtn.prop('disabled', true);
        
        // Сбор данных формы
        const formData = {
            action: 'lcf_submit',
            nonce: lcf_ajax.nonce,
            name: $('#lcf_name').val().trim(),
            email: $('#lcf_email').val().trim(),
            phone: $('#lcf_phone').val().trim(),
            message: $('#lcf_message').val().trim()
        };
        
        // AJAX запрос
        $.ajax({
            url: lcf_ajax.ajax_url,
            type: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    responseDiv.addClass('lcf-success')
                              .text(response.data.message)
                              .show();
                    form[0].reset();
                    if (charCount.length) {
                        charCount.text('0/500');
                    }
                } else {
                    if (response.data && response.data.errors) {
                        // Показать ошибки полей
                        Object.keys(response.data.errors).forEach(field => {
                            $('#' + field + '_error').text(response.data.errors[field]);
                        });
                    } else {
                        responseDiv.addClass('lcf-error-message')
                                  .text(response.data?.message || 'Ошибка отправки')
                                  .show();
                    }
                }
            },
            error: function() {
                responseDiv.addClass('lcf-error-message')
                          .text('Произошла ошибка соединения')
                          .show();
            },
            complete: function() {
                btnText.show();
                spinner.hide();
                submitBtn.prop('disabled', false);
            }
        });
    });
});
