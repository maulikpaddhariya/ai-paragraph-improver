jQuery(function ($) {

    $('#aipi-verify-key').on('click', function () {

        $('#aipi-verify-result').text('Verifying...');

        $.post(
            ajaxurl,
            {
                action: 'aipi_verify_key',
                _ajax_nonce: aipiVerify.nonce,
            },
            function ( response ) {

                if ( response.success ) {
                    $('#aipi-verify-result')
                        .css('color', 'green')
                        .text(response.data);
                } else {
                    $('#aipi-verify-result')
                        .css('color', 'red')
                        .text(response.data);
                }
            }
        );
    });

});
