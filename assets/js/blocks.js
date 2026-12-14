/**
 * Editor side of the Tensorust Tools blocks. All blocks are rendered by PHP.
 * Plain ES5 with WordPress globals, so no build step is needed.
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var registerBlockType = wp.blocks.registerBlockType;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var c = wp.components;
	var ServerSideRender = wp.serverSideRender;
	var embeds = window.tensorustToolsEmbeds || {};

	function panel( children ) {
		return el(
			InspectorControls,
			null,
			el( c.PanelBody, { title: __( 'Settings', 'tensorust-tools' ), initialOpen: true }, children )
		);
	}

	function preview( name, attributes ) {
		return el( ServerSideRender, { block: name, attributes: attributes } );
	}

	function placeholder( icon, label, text ) {
		return el( c.Placeholder, { icon: icon, label: label, instructions: text } );
	}

	registerBlockType( 'tensorust-tools/llm-prices', {
		edit: function ( props ) {
			var a = props.attributes;
			return el(
				'div',
				useBlockProps(),
				panel( [
					el( c.TextControl, {
						key: 'provider',
						label: __( 'Providers (comma separated, empty for all)', 'tensorust-tools' ),
						value: a.provider,
						onChange: function ( v ) {
							props.setAttributes( { provider: v } );
						},
					} ),
					el( c.RangeControl, {
						key: 'limit',
						label: __( 'Rows (0 for all)', 'tensorust-tools' ),
						min: 0,
						max: 500,
						value: a.limit,
						onChange: function ( v ) {
							props.setAttributes( { limit: v || 0 } );
						},
					} ),
					el( c.ToggleControl, {
						key: 'search',
						label: __( 'Show filter box', 'tensorust-tools' ),
						checked: !! a.search,
						onChange: function ( v ) {
							props.setAttributes( { search: v } );
						},
					} ),
				] ),
				preview( 'tensorust-tools/llm-prices', a )
			);
		},
		save: function () {
			return null;
		},
	} );

	registerBlockType( 'tensorust-tools/llm-calculator', {
		edit: function ( props ) {
			var a = props.attributes;
			return el(
				'div',
				useBlockProps(),
				panel(
					el( c.TextControl, {
						label: __( 'Default model id (optional)', 'tensorust-tools' ),
						help: __( 'For example claude-sonnet-5-5 or gpt-6-sol.', 'tensorust-tools' ),
						value: a.model,
						onChange: function ( v ) {
							props.setAttributes( { model: v } );
						},
					} )
				),
				placeholder(
					'calculator',
					__( 'LLM Cost Calculator', 'tensorust-tools' ),
					__( 'Visitors pick a model and enter token counts. Preview it on the published page.', 'tensorust-tools' )
				)
			);
		},
		save: function () {
			return null;
		},
	} );

	registerBlockType( 'tensorust-tools/restricted-party-check', {
		edit: function () {
			return el(
				'div',
				useBlockProps(),
				preview( 'tensorust-tools/restricted-party-check', {} )
			);
		},
		save: function () {
			return null;
		},
	} );

	registerBlockType( 'tensorust-tools/tfr-map', {
		edit: function ( props ) {
			var a = props.attributes;
			function num( key, label, min, max, step ) {
				return el( c.TextControl, {
					key: key,
					type: 'number',
					label: label,
					min: min,
					max: max,
					step: step,
					value: a[ key ],
					onChange: function ( v ) {
						var o = {};
						o[ key ] = parseFloat( v );
						if ( ! isNaN( o[ key ] ) ) {
							props.setAttributes( o );
						}
					},
				} );
			}
			return el(
				'div',
				useBlockProps(),
				panel( [
					num( 'lat', __( 'Center latitude', 'tensorust-tools' ), -90, 90, 'any' ),
					num( 'lon', __( 'Center longitude', 'tensorust-tools' ), -180, 180, 'any' ),
					num( 'zoom', __( 'Zoom (1-18)', 'tensorust-tools' ), 1, 18, 1 ),
					num( 'height', __( 'Height (px)', 'tensorust-tools' ), 200, 1200, 10 ),
				] ),
				placeholder(
					'location-alt',
					__( 'Drone TFR Map', 'tensorust-tools' ),
					__( 'The live map of temporary flight restrictions appears on the published page.', 'tensorust-tools' )
				)
			);
		},
		save: function () {
			return null;
		},
	} );

	registerBlockType( 'tensorust-tools/embed', {
		edit: function ( props ) {
			var a = props.attributes;
			var options = Object.keys( embeds ).map( function ( k ) {
				return { value: k, label: embeds[ k ] };
			} );
			return el(
				'div',
				useBlockProps(),
				panel( [
					el( c.SelectControl, {
						key: 'tool',
						label: __( 'Tool', 'tensorust-tools' ),
						value: a.tool,
						options: options,
						onChange: function ( v ) {
							props.setAttributes( { tool: v } );
						},
					} ),
					el( c.RangeControl, {
						key: 'height',
						label: __( 'Height (px)', 'tensorust-tools' ),
						min: 200,
						max: 2000,
						step: 10,
						value: a.height,
						onChange: function ( v ) {
							props.setAttributes( { height: v || 640 } );
						},
					} ),
				] ),
				placeholder(
					'admin-tools',
					embeds[ a.tool ] || __( 'Tensorust Tool Embed', 'tensorust-tools' ),
					__( 'The tool appears in a frame on the published page.', 'tensorust-tools' )
				)
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp );
