function initUnaca() {
    $('.unaca-t').each(function() {
        var oTrack = $(this);
        var oCarousel = oTrack.closest('.unaca');
        var oPrevious = oCarousel.find('.unaca-c-b');
        var oNext = oCarousel.find('.unaca-c-f');
        var oElement = this;

        function updateControls() {
            // scrollLeft is fractional and negative in RTL. The scroll extent is rounded.
            var iOffset = Math.abs(oElement.scrollLeft);
            oPrevious.prop('disabled', iOffset < 1);
            oNext.prop('disabled', oElement.scrollWidth - oElement.clientWidth - iOffset < 1);
        }

        function move(iStep) {
            var iDirection = oTrack.css('direction') === 'rtl' ? -1 : 1;
            oElement.scrollBy({left: iDirection * iStep * oElement.clientWidth});
        }

        if(!oCarousel.hasClass('unaca-ready')) {
            oPrevious.on('click', function() { move(-1); });
            oNext.on('click', function() { move(1); });
            oTrack.on('scroll', updateControls);
            oTrack.closest('.unaca').addClass('unaca-ready');
        }

        updateControls();
    });
}

$(window).on('resize', initUnaca);
$(document).ready(initUnaca);
