(function($){
    function initScroller($el){
        var drag = $el.data('drag') === 1 || $el.data('drag') === 'yes' || $el.data('drag') === true;
        var gap = parseInt($el.data('gap')) || 8;
        var scrollColor = $el.data('scrollbar') || '';

        // apply gap as inline style (for robustness)
        $el.css('gap', gap + 'px');

        // apply scrollbar color as inline CSS var
        if(scrollColor){
            $el.css('--unmim-scrollbar', scrollColor);
            // webkit thumb
            var styleId = 'unmim-scroll-style-' + $el.attr('id');
            if(!document.getElementById(styleId)){
                var css = '#' + $el.attr('id') + '::-webkit-scrollbar-thumb{ background:' + scrollColor + ' }';
                var style = document.createElement('style');
                style.id = styleId;
                style.appendChild(document.createTextNode(css));
                document.head.appendChild(style);
            }
        }

        // Drag to scroll
        if(drag){
            var isDown = false, startX, scrollLeft;
            $el.on('mousedown touchstart', function(e){
                isDown = true;
                startX = (e.type === 'touchstart') ? e.originalEvent.touches[0].pageX - $el.offset().left : e.pageX - $el.offset().left;
                scrollLeft = $el.scrollLeft();
                $el.addClass('unmim-dragging');
            });
            $(document).on('mouseup touchend', function(){
                isDown = false;
                $el.removeClass('unmim-dragging');
            });
            $el.on('mousemove touchmove', function(e){
                if(!isDown) return;
                e.preventDefault();
                var x = (e.type === 'touchmove') ? e.originalEvent.touches[0].pageX - $el.offset().left : e.pageX - $el.offset().left;
                $el.scrollLeft(scrollLeft - (x - startX));
            });
        }
    }

    // Init on document ready and when Elementor renders
    $(function(){
        $('.unmim-cat-scroller').each(function(){ initScroller($(this)); });
    });

    // Elementor: init on editor render
    if ( window.elementorFrontend ) {
        jQuery(window).on('elementor/frontend/init', function(){
            elementorFrontend.hooks.addAction( 'frontend/element_ready/unmim_cat_scroller.default', function($scope){
                initScroller($scope.find('.unmim-cat-scroller'));
            } );
        } );
    }
})(jQuery);
