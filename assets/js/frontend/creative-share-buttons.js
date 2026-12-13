/**
 * OpenBuilder: share buttons widget.
 *
 * Opens the network's share page in a small window (email and print act in
 * place). The shared address is the custom URL from the widget settings or
 * the current page.
 */
( function ( $ ) {
	'use strict';

	var TEMPLATES = {
		facebook: 'https://www.facebook.com/sharer.php?u={url}',
		twitter: 'https://twitter.com/intent/tweet?text={text}&url={url}',
		'x-twitter': 'https://x.com/intent/tweet?text={text}&url={url}',
		threads: 'https://threads.net/intent/post?text={text}%20{url}',
		linkedin: 'https://www.linkedin.com/shareArticle?mini=true&url={url}&title={title}&summary={text}&source={url}',
		pinterest: 'https://www.pinterest.com/pin/create/button/?url={url}&media={image}&description={text}',
		reddit: 'https://reddit.com/submit?url={url}&title={title}',
		vk: 'https://vk.com/share.php?url={url}&title={title}&description={text}&image={image}',
		odnoklassniki: 'https://connect.ok.ru/offer?url={url}&title={title}&imageUrl={image}',
		tumblr: 'https://tumblr.com/share/link?url={url}',
		digg: 'https://digg.com/submit?url={url}',
		skype: 'https://web.skype.com/share?url={url}',
		stumbleupon: 'https://www.stumbleupon.com/submit?url={url}',
		mix: 'https://mix.com/add?url={url}',
		telegram: 'https://telegram.me/share/url?url={url}&text={text}',
		pocket: 'https://getpocket.com/edit?url={url}',
		xing: 'https://www.xing.com/spi/shares/new?url={url}',
		whatsapp: 'https://api.whatsapp.com/send?text=*{title}*%0A{text}%0A{url}',
		email: 'mailto:?subject={title}&body={text}%0A{url}',
	};

	openBuilderFrontend.addHandler( 'share-buttons', function () {
		return elementorModules.frontend.handlers.Base.extend( {
			getDefaultElements: function () {
				return { $buttons: this.$element.find( '.elementor-share-btn' ) };
			},

			bindEvents: function () {
				if ( elementorFrontend.isEditMode() ) {
					return;
				}
				this.elements.$buttons.on( 'click', this.onShare.bind( this ) );
				this.elements.$buttons.on( 'keydown', function ( event ) {
					if ( 'Enter' === event.key || ' ' === event.key ) {
						event.preventDefault();
						$( this ).trigger( 'click' );
					}
				} );
			},

			network: function ( button ) {
				var match = ( button.className || '' ).match( /elementor-share-btn_([\w-]+)/ );
				return match ? match[ 1 ] : '';
			},

			data: function () {
				var post = ( elementorFrontend.config && elementorFrontend.config.post ) || {};
				var url = this.getElementSettings( 'share_url' );
				var description = $( 'meta[name="description"]' ).attr( 'content' );

				url = url && url.url ? url.url : window.location.href;

				return {
					url: url,
					title: post.title || document.title,
					text: post.excerpt || description || post.title || document.title,
					image: post.featuredImage || '',
				};
			},

			onShare: function ( event ) {
				var network = this.network( event.currentTarget );
				var data;
				var link;

				if ( 'print' === network ) {
					window.print();
					return;
				}

				if ( ! TEMPLATES[ network ] ) {
					return;
				}

				data = this.data();
				link = TEMPLATES[ network ].replace( /\{(\w+)\}/g, function ( all, key ) {
					return encodeURIComponent( data[ key ] || '' );
				} );

				if ( 'email' === network ) {
					window.location.href = link;
					return;
				}

				var width = 640;
				var height = 480;
				var left = window.screenX + ( window.outerWidth - width ) / 2;
				var top = window.screenY + ( window.outerHeight - height ) / 2;

				window.open( link, '', 'toolbar=0,status=0,menubar=0,noopener,width=' + width + ',height=' + height + ',left=' + left + ',top=' + top );
			},
		} );
	} );
}( jQuery ) );
