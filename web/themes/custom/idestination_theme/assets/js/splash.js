jQuery(document).ready(function($) {
    /* Counter */
    showfancybox(".fancybox");
    $(".stat-count").each(function() {
        //alert('ok');
        $(this).data('count', parseInt($(this).html(), 10));
        $(this).html('0');
        count($(this));
    });
    /*tooltips*/
    $('.dtooltip').tooltip({
    container: 'body'
  });

    jQuery(".conference-room-name div").click(function(){
         jQuery(".conference-room-name div").removeClass("highlight");
                 jQuery(this).addClass("highlight");
     });
  
  $('.region-navigation').click(function(e){
     if($(e.target).hasClass('region-navigation')){
       $('body').removeClass('menu-open');
     }
  });

    // setInterval(function(){
    //     $(".upload-content-dsm-msg").toggleClass("up_color");
    // }, 500);
    

  $('.region-search').hide();
  $('.search-toggle').click(function(){
    $('.region-search').fadeIn("slow",function(){
      $(this).find('input[type=text]').focus();
    });
    return false;
  });
  $('.search-close').click(function(){
    $('.region-search').fadeOut("slow");
    return false;
  });
    $(".facebook-feed").mCustomScrollbar();
    

    // var offsetTop = $('.page-merchops-project-list .view-merchops-project-list .view-content').offset().top;
    // console.log(offsetTop);
    // $('.page-merchops-project-list #block-views-merchops-noticeboard-block').css('margin-top',offsetTop);
});


function count($this) {
    var current = parseInt($this.html(), 10);
    current = current + 1; /* Where 50 is increment */

    $this.html(++current);
    if (current > $this.data('count')) {
        $this.html($this.data('count'));
    } else {
        setTimeout(function() {
            count($this)
        }, 50);
    }
}

function showfancybox($element){
    jQuery($element).fancybox({
        arrows: true,
        padding: 0,
        closeBtn: true,
        openEffect: 'fade',
        closeEffect: 'fade',
        prevEffect: 'fade',
        nextEffect: 'fade',
        helpers: {
            media: {},
            overlay: {
                locked: false
            },
            buttons: false,
            thumbs: {
                width: 50,
                height: 50
            },
            title: {
                type: 'inside'
            }
        },
        beforeLoad: function () {
            var el, id = jQuery(this.element).data('title-id');
            if (id) {
                el = jQuery('#' + id);
                if (el.length) {
                    this.title = el.html();
                }
            }
        }
    });
}


