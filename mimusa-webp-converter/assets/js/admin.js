jQuery(document).ready(function($){
    var frame;
    var selection = [];
    $('#mwc-select').on('click', function(e){
        e.preventDefault();
        if (frame) frame.open();
        frame = wp.media({
            title: 'Seleccionar imágenes',
            button: { text: 'Seleccionar' },
            library: { type: 'image' },
            multiple: true
        });
        frame.on('select', function(){
            selection = [];
            var attachments = frame.state().get('selection').toArray();
            $('#mwc-list').empty();
            attachments.forEach(function(att){
                var id = att.id;
                selection.push(id);
                var thumb = att.attributes.sizes && att.attributes.sizes.thumbnail ? att.attributes.sizes.thumbnail.url : att.attributes.url;
                var item = $('<div class="mwc-item" data-id="'+id+'"><img src="'+thumb+'"><div class="mwc-meta"><div class="mwc-fn">'+att.attributes.filename+'</div><div class="mwc-id">ID: '+id+'</div></div></div>');
                $('#mwc-list').append(item);
            });
            if (selection.length) {
                $('#mwc-convert').prop('disabled', false);
            } else {
                $('#mwc-convert').prop('disabled', true);
            }
        });
        frame.open();
    });
    $('#mwc-convert').on('click', function(e){
        e.preventDefault();
        if (!selection.length) return;
        var q = $('#mwc-quality').val();
        var quality_map = { low: 30, medium: 65, high: 100 };
        var numeric = quality_map[q] || 100;
        $('#mwc-log').empty().append('<div class="mwc-info">Convirtiendo '+selection.length+' imagen(es) · Calidad: '+q+' ('+numeric+')...</div>');
        $.post(mwc_ajax.ajax_url, { action: 'mwc_convert_attachments', ids: selection, nonce: mwc_ajax.nonce, quality: q }, function(res){
            $('#mwc-log').empty();
            if (!res || !res.success) {
                $('#mwc-log').append('<div class="mwc-error">Error en la conversión</div>');
                return;
            }
            var results = res.data;
            for (var id in results) {
                var r = results[id];
                if (r.status === 'success') {
                    $('#mwc-list').find('.mwc-item[data-id="'+id+'"]').addClass('mwc-done').append('<div class="mwc-url"><a href="'+r.url+'" target="_blank">Ver WebP</a></div>');
                    $('#mwc-log').append('<div class="mwc-success">ID '+id+' convertido · Calidad: '+r.quality+'</div>');
                } else {
                    $('#mwc-list').find('.mwc-item[data-id="'+id+'"]').addClass('mwc-fail');
                    $('#mwc-log').append('<div class="mwc-error">ID '+id+' error: '+r.message+'</div>');
                }
            }
            $('#mwc-convert').prop('disabled', true);
            selection = [];
        }, 'json').fail(function(){
            $('#mwc-log').empty().append('<div class="mwc-error">Error de conexión</div>');
        });
    });
});
