document.addEventListener('DOMContentLoaded', (event) => {
   const projectSlider = document.querySelectorAll('[data-project-slider]');

   if (projectSlider.length) {
       projectSlider.forEach(item => {
           let params = {
               spaceBetween: 16,
               slidesPerView: 'auto',
               observer: true,
               breakpoints: {
                   1024: {
                       spaceBetween: 10,
                   }
               }
           };

           if (item.closest('[data-project-parent]')) {
               let parent = item.closest('[data-project-parent]'),
                   prev = parent.querySelector('[data-project-prev]'),
                   next = parent.querySelector('[data-project-next]');

               params = {
                   spaceBetween: 16,
                   slidesPerView: 'auto',
                   observer: true,
                   breakpoints: {
                       1024: {
                           spaceBetween: 10,
                       }
                   },
                   navigation: {
                       nextEl: next,
                       prevEl: prev,
                   },
               };
           }

           let slider = new Swiper(item, params);

           $('.projects-filter__btn').on('click', function() {
               let route = $(this).data('route').split(',');
               $('.projects-filter__btn').removeClass('active btn_white');
               $('.projects-filter__btn').addClass('btn_grey');
               $(this).removeClass('btn_grey');
               $(this).addClass('active btn_white');
               $('.projects-slider [data-route]').hide();
               route.forEach(element => $(`.swiper-slide[data-route="${element}"]`).show());
               slider.update();
           });
       });

   }



    const projectGalSlider = document.querySelectorAll('[data-projects-slider]');

    if (projectGalSlider.length) {
        projectGalSlider.forEach(item => {
            let parent = item.closest('[data-projects-parent]'),
                prev = parent.querySelector('[data-projects-prev]'),
                next = parent.querySelector('[data-projects-next]');

            let slider = new Swiper(item, {
                spaceBetween: 15,
                slidesPerView: 'auto',
                navigation: {
                    nextEl: next,
                    prevEl: prev,
                },
            });
        })
    }

    const eventsPageSlider = document.querySelectorAll('.events__promo');

    if (eventsPageSlider.length) {
        eventsPageSlider.forEach(item => {
            let slider = new Swiper(item, {
                spaceBetween: 10,
                slidesPerView: 'auto',
                breakpoints: {
                    1024: {
                        spaceBetween: 20,
                    }
                }
            });
        })
    }

    const eventsSlider = document.querySelectorAll('[data-events-slider]');

    if (eventsSlider.length) {
        eventsSlider.forEach(item => {
            let parent = item.closest('[data-events-parent]'),
                prev = parent.querySelector('[data-events-prev]'),
                next = parent.querySelector('[data-events-next]');

            let slider = new Swiper(item, {
                spaceBetween: 20,
                slidesPerView: 'auto',
                navigation: {
                    nextEl: next,
                    prevEl: prev,
                },
                // breakpoints: {
                //     1024: {
                //         spaceBetween: 10,
                //     }
                // }
            });
        })
    }

    const ambassadorSlider = document.querySelectorAll('[data-ambassador-slider]');

    if (ambassadorSlider.length) {
        ambassadorSlider.forEach(item => {
            let parent = item.closest('[data-ambassador-parent]'),
                prev = parent.querySelector('[data-ambassador-prev]'),
                next = parent.querySelector('[data-ambassador-next]');

            let slider = new Swiper(item, {
                spaceBetween: 30,
                slidesPerView: 'auto',
                navigation: {
                    nextEl: next,
                    prevEl: prev,
                },
                // breakpoints: {
                //     1024: {
                //         spaceBetween: 10,
                //     }
                // }
            });
        })
    }

    const sliders = document.querySelectorAll('[data-slider]');

    if (sliders.length) {
        sliders.forEach(item => {
            let parent = item.closest('[data-parent]'),
                prev = parent.querySelector('[data-prev]'),
                next = parent.querySelector('[data-next]');

            let slider = new Swiper(item, {
                autoplay: {
                    delay: 6000,
                },
                loop: true,
                spaceBetween: 10,
                slidesPerView: 1,
                navigation: {
                    nextEl: next,
                    prevEl: prev,
                },
                // breakpoints: {
                //     1024: {
                //         spaceBetween: 10,
                //     }
                // }
            });
        })
    }

    const article = document.querySelectorAll('[data-article]');

    if (article.length) {
        article.forEach(item => {
            let parent = item.closest('[data-parent]'),
                prev = parent.querySelector('[data-prev]'),
                next = parent.querySelector('[data-next]');

            let slider = new Swiper(item, {
                autoplay: {
                    delay: 6000,
                },
                loop: true,
                loopedSlides: 2,
                spaceBetween: 20,
                centeredSlides: true,
                slidesPerView: 1,
                navigation: {
                    nextEl: next,
                    prevEl: prev,
                },
            });
        })
    }

    const gallerySlider = document.querySelectorAll('.gallery-slider');

    if (gallerySlider.length) {
        gallerySlider.forEach(item => {
            let slider = new Swiper(item, {
                spaceBetween: 20,
                slidesPerView: 'auto',
                loop: true,
            });
        })
    }

    const filterSlider = document.querySelectorAll('.projects__filter-slider');

    if (filterSlider.length) {
        filterSlider.forEach(item => {
            let slider = new Swiper(item, {
                spaceBetween: 5,
                slidesPerView: 'auto',
                observer: true,
                resizeObserver: true,
                mousewheel: {
                    invert: false,
                },
            });
            // setTimeout(() => {
            //     slider.update();
            // }, 1000);
        })
    }
});