( function ( wp ) {

    const el = wp.element.createElement;
    const { BlockControls } = wp.blockEditor;
    const { ToolbarButton, Notice } = wp.components;
    const { useSelect, useDispatch } = wp.data;
    const { useState, Fragment } = wp.element;
    const apiFetch = wp.apiFetch;

    apiFetch.use(
        apiFetch.createNonceMiddleware( aipiData.nonce )
    );

    function AIPIParagraphToolbar() {

        const [ loading, setLoading ] = useState( false );
        const [ error, setError ] = useState( '' );
        const [ success, setSuccess ] = useState( '' );

        const { selectedBlock } = useSelect( ( select ) => {
            return {
                selectedBlock: select( 'core/block-editor' ).getSelectedBlock(),
            };
        } );

        const { updateBlockAttributes } = useDispatch(
            'core/block-editor'
        );

        if (
            ! selectedBlock ||
            selectedBlock.name !== 'core/paragraph'
        ) {
            return null;
        }

        function improveParagraph() {

            setError('');
            setSuccess('');
            setLoading( true );

            const text =
                selectedBlock.attributes.content.replace(
                    /<[^>]*>/g,
                    ''
                );

            apiFetch( {
                path: '/aipi/v1/improve',
                method: 'POST',
                data: { text },
            } )
                .then( ( response ) => {
                    if ( response.result ) {
                        updateBlockAttributes(
                            selectedBlock.clientId,
                            { content: response.result }
                        );
                        setSuccess(
                            'Paragraph improved successfully.'
                        );
                    }
                } )
                .catch( ( err ) => {
                    setError(
                        err?.message ||
                        'AI request failed.'
                    );
                } )
                .finally( () => {
                    setLoading( false );
                } );
        }

        return el(
            Fragment,
            {},
            el(
                BlockControls,
                {},
                el(
                    ToolbarButton,
                    {
                        icon: 'edit',
                        label: 'Improve with AI',
                        onClick: improveParagraph,
                        disabled: loading,
                    }
                )
            ),

            error &&
                el(
                    Notice,
                    {
                        status: 'error',
                        isDismissible: true,
                    },
                    error
                ),

            success &&
                el(
                    Notice,
                    {
                        status: 'success',
                        isDismissible: true,
                    },
                    success
                )
        );
    }

    wp.hooks.addFilter(
        'editor.BlockEdit',
        'aipi/paragraph-toolbar',
        function ( BlockEdit ) {
            return function ( props ) {
                return el(
                    Fragment,
                    {},
                    el( BlockEdit, props ),
                    el( AIPIParagraphToolbar )
                );
            };
        }
    );

} )( window.wp );
