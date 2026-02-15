let timer;

$(document).ready(function () {
    console.log('js ready');
    textCheck();
    maskForPhone();

    Fancybox.bind("[data-fancybox]", {
        on: {
            shouldClose: (fancybox, eventName) => {
                $('.popup-window').css('display', 'none');
            }
        }
    });

    $('.tag_1').liMarquee({
        circular:true,
        scrollDelay: 150,
        startShow:true,
    });
    $('.tag_2').liMarquee({
        direction: 'right',
        circular:true,
        startShow:true
    });
    $('.tag_3').liMarquee({
        circular:true,
        scrollDelay: 120,
        startShow:true
    });
    $('.tag_4').liMarquee({
        direction: 'right',
        circular:true,
        scrollDelay: 200,
        startShow:true
    });
    $('.tag_5').liMarquee({
        circular:true,
        scrollDelay: 100,
        startShow:true
    });
    $('.pattern').liMarquee({
        circular:true,
        scrollDelay: 100,
        hoverStop: false,
        scrollStop: false,
        startShow:true
    });

    $('.tag__link').on('click', function () {
        $(location).attr('href',$(this).attr('href'));
    })

    if ($(window).width() >= '1104') {
        $('nav.header__menu > .header__menu--top').appendTo($('header.header > .container > .row'));
    } else {
        $('nav.header__menu > .header__menu--top').prependTo($('nav.header__menu'));
    }

    let menu = $('.header__menu'),
        headerHeight = $('.header').outerHeight();
    if ($(window).width() < '1104') {
        menu.css({'padding-top': headerHeight});
        menuParentClick();
    }

    $('main').css({'margin-top': '-' + headerHeight + 'px', 'padding-top': headerHeight});
    $('.event').css({'margin-top': '-' + headerHeight + 'px'});

    $('main').on('click', '.ajax button', function() {
        var targetContainer = $('main .events__list.events-list'),
            url =  $('main .ajax button').data('url');
        console.log(targetContainer);
        if (url !== undefined) {
            $.ajax({
                type: 'GET',
                url: url,
                dataType: 'HTML',
                success: function(data) {
                    $('.ajax').remove();
                    var elements = $(data).find('.events__list.events-list').children(),
                        pagination = $(data).find('.ajax');
                    console.log(pagination);
                    targetContainer.append(elements);
                    targetContainer.after(pagination);
                }
            })
        }
    });

    if ($('.event-header__share')) {
        $('.event-header__share').on('click', e => {
            e.preventDefault();
            $('.share-modal').addClass('active');
        });

        $('.share-modal__close').on('click', e => {
            $('.share-modal').removeClass('active');
        });
    }

    $('button[data-click="passwordShow"]').click(function() {
        $(this).closest('label').find('input[type="password"]').attr('type','text');
    });
    $('button[data-click="calendar"]').click(function() {
        $(this).prev('input').click();
    });

    if ($('.road-tabs__btn')) {
        $('.road-tabs__btn').on('click', function(e) {
            e.preventDefault();
            changeTab($(this));
        });
    }

    if ($('.lk-events__tabs .btn[data-tab]')) {
        $('.lk-events__tabs .btn[data-tab]').on('click', function(e) {
            e.preventDefault();
            changeTabEvents($(this));
        });
    }

//    $('select:not(.studday__more--item):not(#form_dropdown_EVENT_EDUCATION):not(#INSTITUTION)').select2({
//        'width': 'style',
//    });

    $('.fx-modal__close').on('click', function(e) {
        e.preventDefault();
        clearTimeout(timer);
        $(this).closest('.fx-modal').removeClass('active')
    });

    $('.event-card__cancel').on('click', function (e) {
        e.preventDefault();
        if ($('.fx-modal.cancel').hasClass('active')) {
            return false;
        } else {
            showStatus('cancel');
        }
    });

    // $('.projects-filter__btn').on('click', function() {
    //     let route = $(this).data('route');
    //     $('.projects-filter__btn').removeClass('active btn_white');
    //     $('.projects-filter__btn').addClass('btn_grey');
    //     $(this).removeClass('btn_grey');
    //     $(this).addClass('active btn_white');
    //     $('.projects-slider__item').hide();
    //     $(`.projects-slider__item[data-route="${route}"]`).show();
    // });

    $('form').on('click, focus', '#PERSONAL_BIRTHDAY', function () {
        $(this).closest('label').find('button.calendar').click();
    })

    var today = new Date();
    var dd = today.getDate();
    var mm = today.getMonth()+1;
    //January is 0!
    var yyyy = today.getFullYear();
    if (dd < 10) {
        dd = '0' + dd;
    }
    if (mm < 10) {
        mm = '0' + mm;
    }
    today = dd + '.' + mm + '.' + yyyy;

    $('#PERSONAL_BIRTHDAY').inputmask("datetime", {
        inputFormat: "dd.mm.yyyy",
        placeholder: today,
        min: "01.01.1900",
    });


    $('#PERSONAL_BIRTHDAY').blur(function () {
        if (isNaN(Date.parse($('#PERSONAL_BIRTHDAY').val())) || Date.parse($('#PERSONAL_BIRTHDAY').val()) > Date.parse(today)) {
            $('#PERSONAL_BIRTHDAY').val('');
        }
    })
})

function showStatus(selector) {
    clearTimeout(timer);
    $('.fx-modal').removeClass('active');
    $(`.fx-modal.${selector}`).addClass('active');
    timer = setTimeout(function() {
        $('.fx-modal').removeClass('active');
    }, 3000);
}

/*
function changeCalendarBlock() {
    var year = Array(new Date().getFullYear(), new Date().getFullYear() + 1),
        arNotWorkConst = Array(
            '01.01.',
            '01.02.',
            '01.03.',
            '01.04.',
            '01.05.',
            '01.06.',
            '01.07.',
            '01.08.',
            '03.08.',
            '12.29.',
            '12.30.',
            '12.31.'
        ),
        arNotWorkMore = Array(
            '12.13.',
            '12.14.',
            '12.23.',
            '12.24.'
        ),

        arNotWork = $.merge(arNotWorkConst, arNotWorkMore),
        arNotWorkDate = Array();

    if (year.length) {
        year.forEach(function (Y) {
            arNotWork.forEach((value) => {
                arNotWorkDate.push(Date.parse(value + Y));
            })
        });
    };

    var el = $('[id ^= "calendar_popup_"]'),
        links = el.find(".bx-calendar-cell"),
        date = new Date();

    for (var i =0; i < links.length; i++) {
        var atrDate = links[i].attributes['data-date'].value,
            d = date.valueOf(),
            g = links[i].innerHTML,
            correctTimeZones = Math.abs(new Date(atrDate * 1000).getTimezoneOffset() * 60 * 1000);

        if (date - atrDate > 0 || arNotWorkDate.includes(Number(atrDate) - correctTimeZones) || atrDate >= 1739750400000) {
            $('[data-date="' + atrDate +'"]').addClass("bx-calendar-date-hidden disabled");
        }
    }
}

function changeCalendar() {
    changeCalendarBlock();
    var BXcalendars = BX.findChildrenByClassName(document, 'bx-calendar-cell-block', true);

    const callback = function(mutationsList, observer) {
        changeCalendarBlock();
    };
    const observer = new MutationObserver(callback);
    BXcalendars.forEach(function(item, i, arr) {
        observer.observe(item, { attributes: true, childList: true, subtree: false });
    });
}
*/

function changeCalendarBirthdayBlock() {
    var el = $('[id ^= "calendar_popup_"]');
    var links = el.find(".bx-calendar-cell");
    var date = new Date();

    for (var i =0; i < links.length; i++) {
        var atrDate = links[i].attributes['data-date'].value;
        var d = date.valueOf();
        var g = links[i].innerHTML;
        if (date - atrDate < 0) {
            $('[data-date="' + atrDate +'"]').addClass("bx-calendar-date-hidden disabled");
        }
    }
}

function changeCalendarBirthday() {
    changeCalendarBirthdayBlock();
    var BXcalendars = BX.findChildrenByClassName(document, 'bx-calendar-cell-block', true);

    const callback = function(mutationsList, observer) {
        changeCalendarBirthdayBlock();
    };
    const observer = new MutationObserver(callback);
    BXcalendars.forEach(function(item, i, arr) {
        observer.observe(item, { attributes: true, childList: true, subtree: false });
    });
}

function menuShow() {
    let button = $('.header__button button'),
        menu = $('.header__menu');
    if (button.hasClass('active')) {
        button.removeClass('active');
        menu.removeClass('active');
        $('body').removeClass('overflow');
    } else {
        button.addClass('active');
        menu.addClass('active');
        $('body').addClass('overflow');
    }
}

function textCheck() {
    let parent = $('.drop-text');

    if (parent) {
        parent.each((index, item) => {
            let container = $(item).find('.drop-text__container'),
                btn = $(item).find('.drop-text__btn');

            if (container && btn) {
                textShow(item, container, btn);
            } else {
                return false;
            }
        });
    } else {
        return false;
    }
}

function loadedClass(container) {
    container.addClass('loaded');
}

function textShow(parent, container, btn) {
    let height = 160;

    $(window).on('load', () => {
        if (container.height() >= height) {
            container.addClass('inactive');
            btn.addClass('active');
        } else {
            container.removeClass('inactive');
            btn.removeClass('active');
            container.addClass('opened');
        }
    });

    btn.on('click', e => {
        e.preventDefault();
        btn.removeClass('active');
        container.addClass('opened');
        container.removeClass('inactive')
    });
}

function changeTab(btn) {
    let index = btn.attr('data-tab');

    if (!btn.hasClass('active')) {
        $('[data-tab]').removeClass('active');
        $('[data-content]').removeClass('active');
        $('[data-map]').removeClass('active');
        btn.addClass('active');
        $(`[data-content="${index}"]`).addClass('active');
        $(`[data-map="${index}"]`).addClass('active');
    } else {
        return false;
    }
}

function changeTabEvents(btn) {
    let index = btn.attr('data-tab');

    if (!btn.hasClass('active')) {
        $('[data-tab]').removeClass(['btn_red', 'active']);
        $('[data-content]').removeClass('active');

        btn.addClass(['active', 'btn_red']);
        $(`[data-content="${index}"]`).addClass('active');
    } else {
        return false;
    }
}

function userLike(status, id) {
    var param = 'STATUS=' + status + '&ID=' + id;
    $.ajax({
        url:     '/ajax/ajax.event.like.php',
        type:     'POST',
        dataType: 'JSON',
        data: param,
        success: function(data) {
            if (data.ok == 'Y') {
                $('[data-id=' + id +'] button[data-type="like"]').removeClass('active').attr({'onclick': 'userLike(\'N\',\'' + id + '\')'});
                if ($('.lk-events__content div[data-id=' + id +']').length) {
                    console.log(id);
                    $('.lk-events__content div[data-id=' + id +']').fadeOut();
                };
            } else {
                $('[data-id=' + id +'] button[data-type="like"]').addClass('active').attr({'onclick': 'userLike(\'Y\',\'' + id + '\')'});
                if ($('.lk-events__content [data-id=' + id +'] button[data-type="like"]').length) {
                    $('.lk-events__content [data-id=' + id +'] button[data-type="like"]').fadeIn();
                };
            }
            if ($('.lk-events__no-content').length) {
                if (data.count < 1) {
                    clearTimeout(timer);
                    timer = setTimeout(function() {
                        $('.lk-events__content[data-content="2"] .lk-events__no-content.inactive').removeClass('inactive');
                    }, 1500);
                }
            }
        },
        error: function(jqXHR, textStatus, errorThrown){
            console.log('Error: '+ errorThrown);
        }
    });
}

function userAction(status, id, form, fest = 0) {
    var param = 'STATUS=' + status + '&ID=' + id + '&BACK=' + $(location).attr('href') + '&FEST=' + fest;
    if (status == 'N' && form > 0) {
        param += '&FORM=' + form;
        $.ajax({
            url: '/ajax/ajax.form.php',
            type: 'POST',
            data: param,
            success: function (data) {
                $('#event_form').html(data);
                new Fancybox([
                    {
                        src: '#event_form',
                        type: 'inline',
                    }
                ])
            }
        })
    } else {
        $.ajax({
            url: '/ajax/ajax.event.action.php',
            type: 'POST',
            dataType: 'JSON',
            data: param,
            success: function (data) {
                if (data.ok == 'Y') {
                    $('[data-id=' + id + '] button[data-type="action"]').removeClass('btn_grey').addClass('btn_red').attr({'onclick': 'userAction(\'N\',\'' + id + '\',\'' + form+ '\')'}).text('Я пойду!');
                    $('.fx-modal__link.return-event').attr({'onclick': 'userAction(\'N\',\'' + id + '\')'});
                    if ($('.event-card_recorded[data-id=' + id + ']').length) {
                        $('.event-card_recorded[data-id=' + id + ']').fadeOut();
                    }
                    ;
                    showStatus('cancel');
                } else {
                    $('[data-id=' + id + '] button[data-type="action"]').removeClass('btn_red').addClass('btn_grey').attr({'onclick': 'userAction(\'Y\',\'' + id + '\',\'' + form + '\')'}).text('Отменить запись');
                    if ($('.event-card_recorded[data-id=' + id + ']').length) {
                        $('.event-card_recorded[data-id=' + id + ']').fadeIn();
                    }
                    ;
                    showStatus('success');
                }
                if ($('.lk-events__no-content').length) {
                    if (data.count < 1) {
                        clearTimeout(timer);
                        timer = setTimeout(function () {
                            $('.lk-events__content[data-content="1"] .lk-events__no-content.inactive').removeClass('inactive');
                        }, 1500);
                    }
                }
                if ($('.lk-nav__counter span').length) {
                    if (data.counter) {
                        $('.lk-nav__counter span').text(data.counter);
                    }
                }
            },
            error: function (jqXHR, textStatus, errorThrown) {
                console.log('Error: ' + errorThrown);
            }
        });
    }
}

function userLogin() {
    document.location.href = '/sign_in/'
}

function partnerDeActive(id) {
    var param = 'STATUS=off&ID=' + id;
    partnerEdit(param);
}

function partnerDelete(id) {
    var param = 'STATUS=del&ID=' + id;
    partnerEdit(param);
}

function partnerEdit(params) {
    $.ajax({
        url: '/ajax/ajax.event.edit.php',
        type: 'POST',
        dataType: 'JSON',
        data: params,
        success: function (data) {
            if (data.status == 'off') {
                if (data.return_off == true) {
                    $('div[data-id=' + data.id + '] > .event-card__inner').css({'filter':'grayscale(100%)'});
                    $('div[data-id=' + data.id + '] > .event-card__inner').find('button[onclick*="partnerDeActive"]').closest('li').remove();
                } else {
                    alert('Ошибка деактивации элемента ' + data.id);
                }
            }
            if (data.status == 'del') {
                if (data.return_del == true) {
                    $('div[data-id=' + data.id + ']').hide();
                } else {
                    alert('Ошибка удаления элемента ' + data.id);
                }
            }
        }
    })
}

function remindMonth(ID) {
    $.ajax({
        url:      '/ajax/ajax.remind.profile.php',
        type:     'POST',
        dataType: 'JSON',
        data:     {'ID': ID},
        success: function(data) {
            if (data['STATUS'] == true) {
                Fancybox.close([{ src: '#control' }]);
            }
        },
        error: function(jqXHR, textStatus, errorThrown){
            console.log('Error: '+ errorThrown);
        }
    });
}

function maskForPhone() {
    $('form').on('click', 'input[type="tel"], input[data-type="tel"]', function () {
        $(this).inputmask({
            mask: ["+7 (999) 999-99-99", "+7 (999) 999-99-99",],
            keepStatic: true,
        })
    })
}

function menuParentClick () {
    $('nav').on('click', '.parent', function () {
        let parent = $(this);
        if (parent.hasClass('active')) {
            parent.removeClass('active');
            parent.children('ul').slideUp();
        } else {
            parent.addClass('active');
            parent.children('ul').slideDown();
        }
    })
}