$(document).ready(function () {
    $('.copy-contact-list-recipients').click(function () {
        let $btn = $(this)
        let $entry = $btn.closest('.contact-list-entry')
        let $recipientRow = $entry.find('.recipient-row')
        let emailAddresses = []

        $recipientRow.each(function () {
            let $recipientRow = $(this)
            let emailAddress = $recipientRow.data('recipient-email')

            if (emailAddress) {
                emailAddresses.push(emailAddress)
            }
        })

        if (emailAddresses.length) {
            navigator.clipboard.writeText(emailAddresses.join("\n")).then(function () {
                //alert('Email addresses copied to clipboard.')
            }, function () {
                alert('Unable to copy to clipboard. Please check your browser permissions.')
            });
        } else {
            alert("No email addresses found.")
        }
    })
});