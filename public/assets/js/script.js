/*-----------------------------------------------------------------------------------
    Template Name: Qomfort - Hotel Booking HTML Template
    Template URI: https://demo.webtend.net/html/qomfort/
    Author: WebTend
    Author URI:  https://webtend.net/
    Version: 1.0

    Note: This is Main JS File.
-----------------------------------------------------------------------------------
	CSS INDEX
	===================
    ## Header Style
    ## Dropdown menu
    ## Submenu Dropdown
    ## Menu Hidden Sidebar
    ## Video Popup
    ## Video Btn with text
    ## Instagram Image
    ## Main Slider
    ## Main Slider Two
    ## Hotel Carousel
    ## Testimonials Slider
    ## Room Two Carousel
    ## Gallery Carousel
    ## Testimonials Two
    ## Services Three
    ## Testimonials Three
    ## History Slider
    ## Room Details
    ## Testimonials Four
    ## Skillbar
    ## Gallery Filter
    ## Fact Counter
    ## Scroll to Top
    ## Nice Select
    ## WOW Animation
    ## Preloader
-----------------------------------------------------------------------------------*/

(function ($) {

    "use strict";

    $(document).ready(function () {

        // ## Header Style and Scroll to Top
        function headerStyle() {
            if ($('.main-header').length) {
                var windowpos = $(window).scrollTop();
                var siteHeader = $('.main-header');
                var scrollLink = $('.scroll-top');
                if (windowpos >= 250) {
                    siteHeader.addClass('fixed-header');
                    scrollLink.fadeIn(300);
                } else {
                    siteHeader.removeClass('fixed-header');
                    scrollLink.fadeOut(300);
                }
            }
        }
        headerStyle();
        
        
        // ## Dropdown menu
        var mobileWidth = 992;
        var navcollapse = $('.navigation li.dropdown');

        navcollapse.hover(function () {
            if ($(window).innerWidth() >= mobileWidth) {
                $(this).children('ul').stop(true, false, true).slideToggle(300);
                $(this).children('.megamenu').stop(true, false, true).slideToggle(300);
            }
        });
        
        // ## Submenu Dropdown Toggle
        if ($('.main-header .navigation li.dropdown ul').length) {
            $('.main-header .navigation li.dropdown').each(function () {
                var $li = $(this);
                if ($li.children('.dropdown-btn').length) {
                    return;
                }
                $li.append('<div class="dropdown-btn"><span class="fas fa-chevron-down"></span></div>');
            });

            //Dropdown Button
            $('.main-header .navigation li.dropdown .dropdown-btn').on('click', function () {
                $(this).prev('ul').slideToggle(500);
                $(this).prev('.megamenu').slideToggle(800);
            });
            
            /* Parent links (Accommodation, About, …) stay clickable — use .dropdown-btn to open submenus on mobile */
        }
        
        // Submenu Dropdown Toggle
        if ($('.main-header .main-menu').length) {
            $('.main-header .main-menu .navbar-toggle').click(function () {
                $(this).prev().prev().next().next().children('li.dropdown').hide();
            });
        }
        
        
         
        // ## Menu Hidden Sidebar Content Toggle
        if($('.menu-sidebar').length){
            //Show Form
            $('.menu-sidebar').on('click', function(e) {
                e.preventDefault();
                $('body').toggleClass('side-content-visible');
            });
            //Hide Form
            $('.hidden-bar .inner-box .cross-icon,.form-back-drop,.close-menu').on('click', function(e) {
                e.preventDefault();
                $('body').removeClass('side-content-visible');
            });
            //Dropdown Menu
            $('.fullscreen-menu .navigation li.dropdown > a').on('click', function() {
                $(this).next('ul').slideToggle(500);
            });
        }
         
        
        
        // ## Video Popup
        if ($.fn.magnificPopup && $('.video-play').length) {
            $('.video-play').magnificPopup({
                type: 'video',
            });
        } 
        
        
        // ## Video Btn with text
        if ($.fn.magnificPopup && $('.video-play-text').length) {
            $('.video-play-text').magnificPopup({
                type: 'video',
            });
        } 
        
        
        // ## Instagram Image Popup Gallery
        if ($.fn.magnificPopup) {
            $('.instagram-item .instagram-gallery').magnificPopup({
                type: 'image',
                gallery: {
                    enabled: true,
                    navigateByImgClick: true,
                },
            });
        }
         
        
        // ## Main Slider
        if ($('.main-slider-active').length) {
            $('.main-slider-active').slick({
                infinite: true,
                arrows: false,
                dots: true,
                fade: true,
                autoplay: true,
                autoplaySpeed: 5000,
                pauseOnHover: false,
                slidesToScroll: 1,
                slidesToShow: 1,
                appendDots: '.main-slider-dots',
            });
        }
          
        
        // ## Main Slider Two (not used on Isange home hero — that uses Bootstrap carousel)
        if ($('.slider-two-active').length) {
            $('.slider-two-active').slick({
                infinite: true,
                arrows: true,
                dots: false,
                fade: true,
                autoplay: true,
                autoplaySpeed: 5000,
                pauseOnHover: false,
                slidesToScroll: 1,
                slidesToShow: 1,
                prevArrow: '<button class="prev-arrow"><i class="fas fa-angle-left"></i></button>',
                nextArrow: '<button class="next-arrow"><i class="fas fa-angle-right"></i></button>',
            });
        }
          
        
        // ## Hotel Carousel
        if ($('.hotel-carousel-active').length) {
            $('.hotel-carousel-active').slick({
                dots: true,
                infinite: true,
                autoplay: false,
                autoplaySpeed: 2000,
                arrows: false,
                speed: 1000,
                focusOnSelect: false,
                slidesToShow: 2,
                slidesToScroll: 1,
                responsive: [
                    {
                        breakpoint: 991,
                        settings: {
                            slidesToShow: 1,
                        }
                    }
                ]
            });
        }
        
        
        // ## Testimonials Slider
        if ($('.testimonial-active').length) {
            $('.testimonial-active').slick({
                dots: true,
                infinite: true,
                autoplay: true,
                autoplaySpeed: 5000,
                arrows: false,
                speed: 1000,
                slidesToShow: 1,
                slidesToScroll: 1,
                asNavFor: '.testimonial-thums',
                appendDots: '.testimonial-dots',
            });
        }
        
        if ($('.testimonial-thums').length) {
            $('.testimonial-thums').slick({
                dots: false,
                infinite: true,
                autoplay: true,
                autoplaySpeed: 5000,
                arrows: false,
                speed: 1000,
                vertical: true,
                slidesToShow: 4,
                slidesToScroll: 1,
                focusOnSelect: true,
                asNavFor: '.testimonial-active',
            });
        }
        
        
        // ## Room Two Carousel
        if ($('.room-two-active').length) {
            $('.room-two-active').slick({
                dots: true,
                infinite: true,
                autoplay: false,
                autoplaySpeed: 2000,
                arrows: false,
                speed: 1000,
                focusOnSelect: false,
                slidesToShow: 3,
                slidesToScroll: 1,
                responsive: [
                    {
                        breakpoint: 991,
                        settings: {
                            slidesToShow: 2,
                        }
                    },
                    {
                        breakpoint: 767,
                        settings: {
                            slidesToShow: 1,
                        }
                    }
                ]
            });
        }
        
        
        // ## Gallery Carousel
        if ($('.gallery-active').length) {
            $('.gallery-active').slick({
                dots: false,
                infinite: true,
                autoplay: true,
                autoplaySpeed: 2000,
                arrows: false,
                speed: 1000,
                variableWidth: true,
                focusOnSelect: false,
                responsive: [
                    {
                        breakpoint: 1400,
                        settings: {
                            variableWidth: false,
                            slidesToShow: 3,
                        }
                    },
                    {
                        breakpoint: 767,
                        settings: {
                            variableWidth: false,
                            slidesToShow: 2,
                        }
                    },
                    {
                        breakpoint: 575,
                        settings: {
                            variableWidth: false,
                            slidesToShow: 1,
                        }
                    }
                ]
            });
        }
        
        
        
        // ## Testimonials Two Slider
        if ($('.testimonial-two-active').length) {
            $('.testimonial-two-active').slick({
                dots: true,
                infinite: true,
                autoplay: true,
                autoplaySpeed: 5000,
                arrows: false,
                speed: 1000,
                slidesToShow: 1,
                slidesToScroll: 1,
                appendDots: '.testimonial-two-dots',
            });
        }
        
        
        // ## Services Three Carousel
        if ($('.services-three-slider').length) {
            $('.services-three-slider').slick({
                dots: true,
                infinite: true,
                autoplay: true,
                autoplaySpeed: 2000,
                arrows: false,
                speed: 1000,
                slidesToShow: 4,
                variableWidth: false,
                focusOnSelect: false,
                responsive: [
                    {
                        breakpoint: 1200,
                        settings: {
                            variableWidth: false,
                            slidesToShow: 3,
                        }
                    },
                    {
                        breakpoint: 992,
                        settings: {
                            variableWidth: false,
                            slidesToShow: 2,
                        }
                    },
                    {
                        breakpoint: 575,
                        settings: {
                            variableWidth: false,
                            slidesToShow: 1,
                        }
                    }
                ]
            });
        }
        
        
        // ## Testimonials Three Carousel
        if ($('.testimonials-three-slider').length) {
            $('.testimonials-three-slider').slick({
                dots: true,
                infinite: true,
                autoplay: true,
                autoplaySpeed: 2000,
                arrows: false,
                speed: 1000,
                slidesToShow: 4,
                variableWidth: false,
                focusOnSelect: false,
                responsive: [
                    {
                        breakpoint: 1200,
                        settings: {
                            variableWidth: false,
                            slidesToShow: 3,
                        }
                    },
                    {
                        breakpoint: 992,
                        settings: {
                            variableWidth: false,
                            slidesToShow: 2,
                        }
                    },
                    {
                        breakpoint: 575,
                        settings: {
                            variableWidth: false,
                            slidesToShow: 1,
                        }
                    }
                ]
            });
        }
        
        
        
        // ## History Slider
        if ($('.history-slider-active').length) {
            $('.history-slider-active').slick({
                dots: false,
                infinite: true,
                autoplay: true,
                autoplaySpeed: 2000,
                arrows: true,
                speed: 1000,
                slidesToShow: 4,
                variableWidth: false,
                focusOnSelect: false,
                prevArrow: '<button class="prev-arrow"><i class="fas fa-angle-left"></i></button>',
                nextArrow: '<button class="next-arrow"><i class="fas fa-angle-right"></i></button>',
                responsive: [
                    {
                        breakpoint: 1300,
                        settings: {
                            variableWidth: false,
                            slidesToShow: 3,
                        }
                    },
                    {
                        breakpoint: 992,
                        settings: {
                            variableWidth: false,
                            slidesToShow: 2,
                        }
                    },
                    {
                        breakpoint: 575,
                        settings: {
                            variableWidth: false,
                            slidesToShow: 1,
                        }
                    }
                ]
            });
        }
        
        
        // ## Room Details Image Carousel
        if ($('.room-details-images').length) {
            $('.room-details-images').slick({
                dots: true,
                infinite: true,
                autoplay: true,
                autoplaySpeed: 5000,
                arrows: false,
                speed: 1000,
                slidesToShow: 1,
                slidesToScroll: 1,
            });
        }
        
        
        // ## Testimonials Four Carousel
        if ($('.testimonials-four-slider').length) {
            $('.testimonials-four-slider').slick({
                dots: true,
                infinite: true,
                autoplay: true,
                autoplaySpeed: 5000,
                arrows: false,
                speed: 1000,
                slidesToShow: 1,
                slidesToScroll: 1,
                appendDots: '.testimonial-four-dots',
            });
        }
        
        
        // ## Skillbar
        if ($.fn.appear && $('.skillbar').length) {
            $('.skillbar').appear(function () {
                $('.skillbar').skillBars({
                    from: 0,
                    speed: 3000,
                    interval: 100,
                });
            });
        }
        
        
        
        // ## Gallery Filter (delegated — works after SPA swaps without rebinding)
        $(document).off('click.maGalleryFilter').on('click.maGalleryFilter', '.gallery-filter li', function () {
            $('.gallery-filter li').removeClass('current');
            $(this).addClass('current');

            var selector = $(this).attr('data-filter');
            if (!$.fn.imagesLoaded || !$.fn.isotope) {
                return;
            }
            $('.gallery-masonry-active').imagesLoaded(function () {
                $('.gallery-masonry-active').isotope({
                    itemSelector: '.item',
                    filter: selector,
                    masonry: {
                        columnWidth: '.item'
                    }
                });
            });

        });
        
        
         /* ## Fact Counter + Text Count - Our Success */
        if ($.fn.appear && $('.counter-text-wrap').length) {
            $('.counter-text-wrap').appear(function () {
                
                var $t = $(this),
                    n = $t.find(".count-text").attr("data-stop"),
                    r = parseInt($t.find(".count-text").attr("data-speed"), 10);

                if (!$t.hasClass("counted")) {
                    $t.addClass("counted");
                    $({
                        countNum: $t.find(".count-text").text()
                    }).animate({
                        countNum: n
                    }, {
                        duration: r,
                        easing: "linear",
                        step: function () {
                            $t.find(".count-text").text(Math.floor(this.countNum));
                        },
                        complete: function () {
                            $t.find(".count-text").text(this.countNum);
                        }
                    });
                }

            }, {
                accY: 0
            });
        }
        

        
        // ## Scroll to Top
        if ($('.scroll-to-target').length) {
            $(".scroll-to-target").on('click', function () {
                var target = $(this).attr('data-target');
                // animate
                $('html, body').animate({
                    scrollTop: $(target).offset().top
                }, 1000);

            });
        }
        
        
        // ## Nice Select
        if ($.fn.niceSelect) {
            $('select').not('.js-native-select').niceSelect();
        }

        window.maInitGalleryMasonryIfPresent = function () {
            if (!$('.gallery-masonry-active').length || !$.fn.imagesLoaded || !$.fn.isotope) {
                return;
            }
            var $g = $('.gallery-masonry-active');
            if ($g.data('isotope')) {
                try {
                    $g.isotope('destroy');
                } catch (e) {
                }
            }
            $g.imagesLoaded(function () {
                $g.isotope({
                    itemSelector: '.item',
                });
            });
        };

        // ## WOW Animation
        if ($('.wow').length) {
            window.maWow = new WOW({
                boxClass: 'wow', // animated element css class (default is wow)
                animateClass: 'animated', // animation css class (default is animated)
                offset: 0, // distance to the element when triggering the animation (default is 0)
                mobile: false, // trigger animations on mobile devices (default is true)
                live: true // act on asynchronously loaded content (default is true)
            });
            window.maWow.init();
        } else {
            window.maWow = null;
        }
        
 
    });
    
    
    /* ==========================================================================
       When document is resize, do
       ========================================================================== */

    $(window).on('resize', function () {
        var mobileWidth = 992;
        var navcollapse = $('.navigation li.dropdown');
        navcollapse.children('ul').hide();
        navcollapse.children('.megamenu').hide();

    });


    /* ==========================================================================
       When document is scroll, do
       ========================================================================== */

    $(window).on('scroll', function () {

        // ## Header Style and Scroll to Top
        function headerStyle() {
            if ($('.main-header').length) {
                var windowpos = $(window).scrollTop();
                var siteHeader = $('.main-header');
                var scrollLink = $('.scroll-top');
                if (windowpos >= 100) {
                    siteHeader.addClass('fixed-header');
                    scrollLink.fadeIn(300);
                } else {
                    siteHeader.removeClass('fixed-header');
                    scrollLink.fadeOut(300);
                }
            }
        }

        headerStyle();

    });

    /* ==========================================================================
       When document is loaded, do
       ========================================================================== */

    function hidePreloaderNow() {
        $('.preloader').remove();
    }

    hidePreloaderNow();

    $(window).on('load', function () {

        hidePreloaderNow();
        
        
        // ## Gallery Filtering
        if (typeof window.maInitGalleryMasonryIfPresent === 'function') {
            window.maInitGalleryMasonryIfPresent();
        }
          
        
    });

})(window.jQuery);

/**
 * After in-app navigation, re-initialize carousels and widgets inside #spa-content only.
 * Full script.js is not reloaded (avoids duplicate jQuery handlers on header/footer).
 */
(function ($) {
    'use strict';

    if (!$ || !$.fn || !$.fn.slick) {
        return;
    }

    var slickSelectors = [
        '.main-slider-active', '.slider-two-active', '.hotel-carousel-active',
        '.testimonial-active', '.testimonial-thums', '.room-two-active',
        '.gallery-active', '.testimonial-two-active', '.services-three-slider',
        '.testimonials-three-slider', '.history-slider-active', '.room-details-images',
        '.testimonials-four-slider',
    ];

    function destroySlickIn($root) {
        slickSelectors.forEach(function (sel) {
            $root.find(sel).each(function () {
                var $el = $(this);
                if ($el.hasClass('slick-initialized')) {
                    try {
                        $el.slick('unslick');
                    } catch (e) {
                    }
                }
            });
        });
    }

    function initSlickIn($root) {
        if ($root.find('.main-slider-active').length) {
            $root.find('.main-slider-active').slick({
                infinite: true,
                arrows: false,
                dots: true,
                fade: true,
                autoplay: true,
                autoplaySpeed: 5000,
                pauseOnHover: false,
                slidesToScroll: 1,
                slidesToShow: 1,
                appendDots: '.main-slider-dots',
            });
        }

        if ($root.find('.slider-two-active').length) {
            $root.find('.slider-two-active').slick({
                infinite: true,
                arrows: true,
                dots: false,
                fade: true,
                autoplay: true,
                autoplaySpeed: 5000,
                pauseOnHover: false,
                slidesToScroll: 1,
                slidesToShow: 1,
                prevArrow: '<button class="prev-arrow"><i class="fas fa-angle-left"></i></button>',
                nextArrow: '<button class="next-arrow"><i class="fas fa-angle-right"></i></button>',
            });
        }

        if ($root.find('.hotel-carousel-active').length) {
            $root.find('.hotel-carousel-active').slick({
                dots: true,
                infinite: true,
                autoplay: false,
                autoplaySpeed: 2000,
                arrows: false,
                speed: 1000,
                focusOnSelect: false,
                slidesToShow: 2,
                slidesToScroll: 1,
                responsive: [
                    { breakpoint: 991, settings: { slidesToShow: 1 } },
                ],
            });
        }

        if ($root.find('.testimonial-active').length) {
            $root.find('.testimonial-active').slick({
                dots: true,
                infinite: true,
                autoplay: true,
                autoplaySpeed: 5000,
                arrows: false,
                speed: 1000,
                slidesToShow: 1,
                slidesToScroll: 1,
                asNavFor: '.testimonial-thums',
                appendDots: '.testimonial-dots',
            });
        }

        if ($root.find('.testimonial-thums').length) {
            $root.find('.testimonial-thums').slick({
                dots: false,
                infinite: true,
                autoplay: true,
                autoplaySpeed: 5000,
                arrows: false,
                speed: 1000,
                vertical: true,
                slidesToShow: 4,
                slidesToScroll: 1,
                focusOnSelect: true,
                asNavFor: '.testimonial-active',
            });
        }

        if ($root.find('.room-two-active').length) {
            $root.find('.room-two-active').slick({
                dots: true,
                infinite: true,
                autoplay: false,
                autoplaySpeed: 2000,
                arrows: false,
                speed: 1000,
                focusOnSelect: false,
                slidesToShow: 3,
                slidesToScroll: 1,
                responsive: [
                    { breakpoint: 991, settings: { slidesToShow: 2 } },
                    { breakpoint: 767, settings: { slidesToShow: 1 } },
                ],
            });
        }

        if ($root.find('.gallery-active').length) {
            $root.find('.gallery-active').slick({
                dots: false,
                infinite: true,
                autoplay: true,
                autoplaySpeed: 2000,
                arrows: false,
                speed: 1000,
                variableWidth: true,
                focusOnSelect: false,
                responsive: [
                    { breakpoint: 1400, settings: { variableWidth: false, slidesToShow: 3 } },
                    { breakpoint: 767, settings: { variableWidth: false, slidesToShow: 2 } },
                    { breakpoint: 575, settings: { variableWidth: false, slidesToShow: 1 } },
                ],
            });
        }

        if ($root.find('.testimonial-two-active').length) {
            $root.find('.testimonial-two-active').slick({
                dots: true,
                infinite: true,
                autoplay: true,
                autoplaySpeed: 5000,
                arrows: false,
                speed: 1000,
                slidesToShow: 1,
                slidesToScroll: 1,
                appendDots: '.testimonial-two-dots',
            });
        }

        if ($root.find('.services-three-slider').length) {
            $root.find('.services-three-slider').slick({
                dots: true,
                infinite: true,
                autoplay: true,
                autoplaySpeed: 2000,
                arrows: false,
                speed: 1000,
                slidesToShow: 4,
                variableWidth: false,
                focusOnSelect: false,
                responsive: [
                    { breakpoint: 1200, settings: { variableWidth: false, slidesToShow: 3 } },
                    { breakpoint: 992, settings: { variableWidth: false, slidesToShow: 2 } },
                    { breakpoint: 575, settings: { variableWidth: false, slidesToShow: 1 } },
                ],
            });
        }

        if ($root.find('.testimonials-three-slider').length) {
            $root.find('.testimonials-three-slider').slick({
                dots: true,
                infinite: true,
                autoplay: true,
                autoplaySpeed: 2000,
                arrows: false,
                speed: 1000,
                slidesToShow: 4,
                variableWidth: false,
                focusOnSelect: false,
                responsive: [
                    { breakpoint: 1200, settings: { variableWidth: false, slidesToShow: 3 } },
                    { breakpoint: 992, settings: { variableWidth: false, slidesToShow: 2 } },
                    { breakpoint: 575, settings: { variableWidth: false, slidesToShow: 1 } },
                ],
            });
        }

        if ($root.find('.history-slider-active').length) {
            $root.find('.history-slider-active').slick({
                dots: false,
                infinite: true,
                autoplay: true,
                autoplaySpeed: 2000,
                arrows: true,
                speed: 1000,
                slidesToShow: 4,
                variableWidth: false,
                focusOnSelect: false,
                prevArrow: '<button class="prev-arrow"><i class="fas fa-angle-left"></i></button>',
                nextArrow: '<button class="next-arrow"><i class="fas fa-angle-right"></i></button>',
                responsive: [
                    { breakpoint: 1300, settings: { variableWidth: false, slidesToShow: 3 } },
                    { breakpoint: 992, settings: { variableWidth: false, slidesToShow: 2 } },
                    { breakpoint: 575, settings: { variableWidth: false, slidesToShow: 1 } },
                ],
            });
        }

        if ($root.find('.room-details-images').length) {
            $root.find('.room-details-images').slick({
                dots: true,
                infinite: true,
                autoplay: true,
                autoplaySpeed: 5000,
                arrows: false,
                speed: 1000,
                slidesToShow: 1,
                slidesToScroll: 1,
            });
        }

        if ($root.find('.testimonials-four-slider').length) {
            $root.find('.testimonials-four-slider').slick({
                dots: true,
                infinite: true,
                autoplay: true,
                autoplaySpeed: 5000,
                arrows: false,
                speed: 1000,
                slidesToShow: 1,
                slidesToScroll: 1,
                appendDots: '.testimonial-four-dots',
            });
        }
    }

    window.maDestroySlickIn = function (rootEl) {
        destroySlickIn($(rootEl));
    };

    window.addEventListener('ma:spa-content', function () {
        var $c = $('#spa-content');
        initSlickIn($c);

        if (typeof window.maInitGalleryMasonryIfPresent === 'function') {
            window.maInitGalleryMasonryIfPresent();
        }

        if (window.maWow && typeof window.maWow.sync === 'function') {
            window.maWow.sync();
        }

        $c.find('select').each(function () {
            var $s = $(this);
            if ($s.next('.nice-select').length) {
                try {
                    $s.niceSelect('destroy');
                } catch (e) {
                }
            }
        });
        if ($.fn.niceSelect) {
            $c.find('select').not('.js-native-select').niceSelect();
        }

        if ($.fn.magnificPopup) {
            $c.find('.video-play').magnificPopup({ type: 'video' });
            $c.find('.video-play-text').magnificPopup({ type: 'video' });
            $c.find('.instagram-item .instagram-gallery').magnificPopup({
                type: 'image',
                gallery: { enabled: true, navigateByImgClick: true },
            });
        }
    });
})(window.jQuery);


// ## Room Calendar
if (jQuery('.room-calendar').length) {
    document.addEventListener('DOMContentLoaded', function() {
        var calendarEl = document.getElementById('calendar');

        var calendar = new FullCalendar.Calendar(calendarEl, {
          initialDate: '2023-08-13',
          editable: true,
          selectable: true,
          businessHours: true,
          dayMaxEvents: true, // allow "more" link when too many events
        });

        calendar.render();
    });
}