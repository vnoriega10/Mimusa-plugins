(function($){
    'use strict';

    // --- Helpers ---
    function isVisible($el){
        if(!$el || $el.length===0) return false;
        return $el.is(':visible') && $el.width() > 0 && $el.height() > 0;
    }

    function firstVisible($set){
        for(var i=0;i<$set.length;i++){
            var $el = $($set[i]);
            if(isVisible($el)) return $el;
        }
        return null;
    }

    function findBySelector(selector){
        if(!selector) return null;
        try {
            var $found = $(selector).filter(':visible');
            if($found.length) return $($found.get(0));
        } catch(e){
            // selector inválido
            return null;
        }
        return null;
    }

    // heurística robusta para localizar carrusel cercano
    // --- helpers for proximity ---
    function distanceBetweenRects(r1, r2){
        // distancia euclidiana entre centros (px)
        var x1 = r1.left + r1.width/2, y1 = r1.top + r1.height/2;
        var x2 = r2.left + r2.width/2, y2 = r2.top + r2.height/2;
        var dx = x1 - x2, dy = y1 - y2;
        return Math.sqrt(dx*dx + dy*dy);
    }
    
    // NEW findCarousel with proximity
    function findCarousel($widget, selector){
        var dbg = $widget.data('unmim-debug') === 1;
        // 1) explicit selector already handled upstream, here auto-only or fallback
    
        // Get widget rect
        var widgetEl = $widget.get(0);
        if(!widgetEl) {
            if(dbg) console.warn('[unmim] widget element missing');
            return null;
        }
        var widgetRect = widgetEl.getBoundingClientRect();
    
        // Candidate selectors to search for common carousels
        var candidateSelectors = [
            '.elementor-swiper', '.swiper-container', '.elementor-image-carousel',
            '.elementor-slides', '.slick-slider', '.jet-carousel', '.elementor-gallery',
            '.owl-carousel', '.wp-block-gallery'
        ];
    
        function collectVisibleCandidates(root){
            var list = [];
            candidateSelectors.forEach(function(sel){
                try {
                    $(sel, root).filter(':visible').each(function(){
                        var $c = $(this);
                        // avoid adding if zero-sized
                        var el = $c.get(0);
                        if(!el) return;
                        var rect = el.getBoundingClientRect();
                        if(rect.width > 8 && rect.height > 8) list.push($c);
                    });
                } catch(e){}
            });
            return list;
        }
    
        // A) Try inside closest column/section/container first (high priority)
        var scopeContainers = $widget.closest('.elementor-column, .elementor-inner-column, .elementor-section, .elementor-container');
        var candidates = [];
        if(scopeContainers && scopeContainers.length){
            scopeContainers.each(function(){
                var root = this;
                candidates = candidates.concat( collectVisibleCandidates(root) );
            });
            if(candidates.length){
                if(dbg) console.log('[unmim] candidates in same column/section:', candidates.length);
            }
        }
    
        // B) Try siblings in same column (widgets near the widget)
        if(candidates.length === 0){
            var $col = $widget.closest('.elementor-column, .elementor-inner-column');
            if($col && $col.length){
                // find carousels inside sibling widgets (exclude our own)
                $col.find('.elementor-widget').not($widget).each(function(){
                    candidates = candidates.concat( collectVisibleCandidates(this) );
                });
                if(dbg) console.log('[unmim] sibling candidates:', candidates.length);
            }
        }
    
        // C) Try section-wide search (all widgets in the same section)
        if(candidates.length === 0){
            var $section = $widget.closest('.elementor-section, .elementor-container');
            if($section && $section.length){
                candidates = candidates.concat( collectVisibleCandidates($section.get(0)) );
                if(dbg) console.log('[unmim] section candidates:', candidates.length);
            }
        }
    
        // D) Global visible candidates (last resort)
        if(candidates.length === 0){
            candidates = collectVisibleCandidates(document);
            if(dbg) console.log('[unmim] global candidates found:', candidates.length);
        }
    
        // If still none, return null
        if(candidates.length === 0){
            if(dbg) console.log('[unmim] no candidates at all');
            return null;
        }
    
        // Choose nearest by center distance to widget
        var best = null;
        var bestDist = Number.POSITIVE_INFINITY;
        candidates.forEach(function($c){
            try {
                var rect = $c.get(0).getBoundingClientRect();
                var d = distanceBetweenRects(widgetRect, rect);
                if(d < bestDist){
                    bestDist = d;
                    best = $c;
                }
            } catch(e){}
        });
    
        if(best){
            if(dbg) console.log('[unmim] selected nearest carousel at distance', Math.round(bestDist), best.get(0));
            return best;
        }
    
        if(dbg) console.log('[unmim] fallback no nearest selected');
        return null;
    }


    // obtener instancia swiper si existe
    function getSwiperInstance($carousel){
        if(!$carousel || $carousel.length===0) return null;
        var el = $carousel.get(0);
        if(!el) return null;
        // Common patterns
        if(el.swiper) return el.swiper;
        // Elementor sometimes stores instance on parent .elementor-swiper
        try {
            var $parent = $carousel.closest('.elementor-swiper, .swiper-container');
            if($parent.length && $parent[0].swiper) return $parent[0].swiper;
        } catch(e){}
        // jQuery data attempts
        try {
            var data = $carousel.data('swiper') || $carousel.data('slick') || $carousel.data('owl.carousel') || $carousel.data('slick');
            if(data) return data;
        } catch(e){}
        return null;
    }

    // disparar botones internos si existen
    function triggerInternalButtons($carousel, dir){
        if(!$carousel || $carousel.length===0) return false;
        var sel = (dir==='next') ? '.swiper-button-next, .elementor-swiper-button-next, .slick-next' : '.swiper-button-prev, .elementor-swiper-button-prev, .slick-prev';
        var $btn = $carousel.find(sel).filter(':visible').first();
        if($btn && $btn.length){
            $btn.trigger('click');
            return true;
        }
        return false;
    }

    function scrollContainer($carousel, dir){
        if(!$carousel || $carousel.length===0) return false;
        var visible = $carousel.innerWidth() || $carousel.width();
        var gap = parseInt($carousel.css('gap')) || 0;
        var amount = Math.max( Math.round(visible - gap), Math.round(visible * 0.8) );
        var newPos = (dir === 'next') ? $carousel.scrollLeft() + amount : $carousel.scrollLeft() - amount;
        $carousel.animate({ scrollLeft: newPos }, 350);
        return true;
    }

    // attach behavior to widget
    function attachToWidget($widget){
        if(!$widget || $widget.length===0) return;

        var dbg = $widget.data('unmim-debug') === 1;
        var selector = (typeof $widget.data('target-selector') !== 'undefined') ? $widget.data('target-selector') : '';
        var auto = $widget.data('auto') == 1 || $widget.data('auto') === 'yes' || $widget.data('auto') === true;

        // try find carousel once
        var $carousel = null;
        if(selector && selector.trim()){
            $carousel = findBySelector(selector.trim());
            if(dbg) console.log('[unmim] explicit selector search ->', selector, $carousel);
        }
        if(!$carousel && auto){
            $carousel = findCarousel($widget, '');
            if(dbg) console.log('[unmim] auto detect ->', $carousel);
        }

        // store target (may be null)
        $widget.data('unmim_target', $carousel);

        // Setup click handlers
        $widget.find('.unmim-remote-arrow--next').off('click.unmim').on('click.unmim', function(e){
            e.preventDefault();
            var $c = $widget.data('unmim_target');
            if(!$c || $c.length===0){
                // re-try dynamic search (for late init)
                $c = (selector && selector.trim()) ? findBySelector(selector.trim()) : findCarousel($widget, selector);
                $widget.data('unmim_target', $c);
            }
            if(!$c || $c.length===0){
                if(dbg) console.warn('[unmim] no target found for next');
                return;
            }
            var s = getSwiperInstance($c);
            if(s){ try{ s.slideNext(); return; }catch(err){ if(dbg) console.error(err); } }
            if(triggerInternalButtons($c,'next')) return;
            scrollContainer($c,'next');
        });

        $widget.find('.unmim-remote-arrow--prev').off('click.unmim').on('click.unmim', function(e){
            e.preventDefault();
            var $c = $widget.data('unmim_target');
            if(!$c || $c.length===0){
                $c = (selector && selector.trim()) ? findBySelector(selector.trim()) : findCarousel($widget, selector);
                $widget.data('unmim_target', $c);
            }
            if(!$c || $c.length===0){
                if(dbg) console.warn('[unmim] no target found for prev');
                return;
            }
            var s = getSwiperInstance($c);
            if(s){ try{ s.slidePrev(); return; }catch(err){ if(dbg) console.error(err); } }
            if(triggerInternalButtons($c,'prev')) return;
            scrollContainer($c,'prev');
        });

        // If no target found, observe DOM for changes and attempt to attach again (for lazy init)
        if(!$widget.data('unmim_target') || !$widget.data('unmim_target').length){
            // MutationObserver safe guard (only in editor/short time)
            var observer = new MutationObserver(function(mutations, obs){
                var $try = (selector && selector.trim()) ? findBySelector(selector.trim()) : findCarousel($widget, selector);
                if($try && $try.length){
                    $widget.data('unmim_target', $try);
                    if(dbg) console.log('[unmim] observer found target ->', $try);
                    obs.disconnect();
                }
            });
            observer.observe(document.body, { childList: true, subtree: true });
            // disconnect after 8s to avoid forever observer
            setTimeout(function(){ try{ observer.disconnect(); }catch(e){} }, 8000);
        }
    }

    // Init existing widgets on DOM ready
    $(function(){
        $('.unmim-remote-arrows').each(function(){ attachToWidget($(this)); });
    });

    // Elementor editor & frontend re-init hook
    if(window.elementorFrontend){
        jQuery(window).on('elementor/frontend/init', function(){
            elementorFrontend.hooks.addAction('frontend/element_ready/unmim_remote_arrows.default', function($scope){
                // if $scope provided, find widget inside it, else do full scan
                var $widgets = $scope ? $scope.find('.unmim-remote-arrows') : jQuery('.unmim-remote-arrows');
                $widgets.each(function(){ attachToWidget(jQuery(this)); });
            });
        });
    }

})(jQuery);
