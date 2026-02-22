$(document).ready(function() {
    // Handle notification read status
    $('.notification-item').click(function() {
        const notificationId = $(this).data('id');
        $.post('/allocation-system/ajax/mark_notification_read.php', {
            notification_id: notificationId
        });
    });

    // File upload preview
    $('.custom-file-input').change(function() {
        const file = this.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                $('#file-preview').attr('src', e.target.result);
                $('.file-preview-container').show();
            }
            reader.readAsDataURL(file);
        }
    });

    // Room selection handling
    $('.room-card').click(function() {
        $('.room-card').removeClass('selected');
        $(this).addClass('selected');
        $('#selected_room').val($(this).data('room-id'));
    });

    // Bed selection handling
    $('.bed-item').click(function() {
        if (!$(this).hasClass('occupied')) {
            $('.bed-item').removeClass('selected');
            $(this).addClass('selected');
            $('#selected_bed').val($(this).data('bed-id'));
        }
    });

    // Form validation
    $('form').submit(function(e) {
        const requiredFields = $(this).find('[required]');
        let isValid = true;

        requiredFields.each(function() {
            if (!$(this).val()) {
                isValid = false;
                $(this).addClass('border-red-500');
            } else {
                $(this).removeClass('border-red-500');
            }
        });

        if (!isValid) {
            e.preventDefault();
            alert('Please fill in all required fields');
        }
    });

    // Success message auto-hide
    setTimeout(function() {
        $('.success-message').fadeOut('slow');
    }, 3000);

    // Mobile menu toggle
    $('#mobile-menu-button').click(function() {
        $('#mobile-menu').toggleClass('hidden');
    });
});
