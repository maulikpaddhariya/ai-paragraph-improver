(function () {
// HARD SAFETY CHECK

    if (
        typeof window.aipiClassic === 'undefined' ||
        !window.aipiClassic.restUrl
    ) {
        console.error('AIPI Classic config missing');
        return;
    }

    if ( typeof tinymce === 'undefined' ) {
        return;
    }
    tinymce.PluginManager.add('aipi_classic', function (editor) {

        editor.addButton('aipi_improve_paragraph', {
            text: 'Improve Paragraph',
            icon: false,
            onclick: function () {

                var selectedText = editor.selection.getContent({
                    format: 'text'
                });

                if (!selectedText) {
                    alert('Please select a paragraph first.');
                    return;
                }

                console.log('REST URL:', window.aipiClassic.restUrl);
                console.log('Nonce:', window.aipiClassic.nonce);

                editor.setProgressState(true);

                // 
                fetch( window.aipiClassic?.restUrl || '', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-WP-Nonce': window.aipiClassic?.nonce || ''
                    },
                    body: JSON.stringify({
                        text: selectedText
                    })
                })
                .then(function (response) {
                    return response.json();
                })
                .then(function (data) {

                    if (data.error) {
                        alert(data.error);
                        return;
                    }

                    if (data.result) {
                        editor.selection.setContent(data.result);
                    }

                })
                .catch(function () {
                    alert('AI request failed. Check API key and billing.');
                })
                .finally(function () {
                    editor.setProgressState(false);
                });
            }
        });

    });

})();
