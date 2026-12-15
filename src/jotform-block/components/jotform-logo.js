/* @jsxRuntime classic */
import * as React from '@wordpress/element';
import logo from '../assets/jotform-logo.svg';

export default function JotformLogo() {
	return (
		<img
			className="jotform-block-logo"
			src={ logo }
			alt="jotform logo"
			width="24"
			height="24"
		/>
	);
}
