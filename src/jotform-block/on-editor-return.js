// Window focus also fires when moving between Gutenberg's iframe and inspector.
// Visibility changes identify a return from another tab without those requests.
export default function onEditorReturn( callback ) {
	const onVisibilityChange = () => {
		if ( document.visibilityState === 'visible' ) {
			callback();
		}
	};
	document.addEventListener( 'visibilitychange', onVisibilityChange );
	return () =>
		document.removeEventListener( 'visibilitychange', onVisibilityChange );
}
