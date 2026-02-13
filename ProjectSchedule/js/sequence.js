$(document).ready(function() {
    $('.up-row').click(function() {
        reSequenceRow('decrement', $(this));
    });

    $('.down-row').click(function() {
        reSequenceRow('increment', $(this));
    });
});

function reSequenceRow(direction, element) {
    var collection = element.data('collection');
    var id = element.closest('tr').data('ident');

    $.getJSON(
        'script-sequence-row.php',
        {
            id : id,
            direction : direction,
            collection : collection
        },
        function(response) {
            if(response.hasOwnProperty('error') && response.error) {
                alert(response.error);
            } else {
                var loc = window.location.href;
                var hashLoc = loc.indexOf('#');
                if(hashLoc != -1) {
                    loc = loc.substring(0, hashLoc);
                }
                loc = loc+'#'+getRowIdPrefixFromCollectionName(collection)+'_'+id;
                window.location = loc;
                window.location.reload(true);
            }
        }
    );
}

function getRowIdPrefixFromCollectionName(collectionName) {
    collectionName = collectionName.toLowerCase();
    if(collectionName.indexOf('phase') != -1) {
        return 'phaserowid';
    } else if(collectionName.indexOf('categor') != -1) {
        return 'categoryrowid';
    } else if(collectionName.indexOf('task') != -1) {
        return 'taskrowid';
    }
    return '';
}