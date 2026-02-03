jQuery(document).ready(function($){
  function fmtBytes(bytes){
    if (!bytes && bytes !== 0) return '0 B';
    var sizes = ['B','KB','MB','GB','TB'];
    var i = 0;
    while (bytes >= 1024 && i < sizes.length - 1){
      bytes = bytes / 1024;
      i++;
    }
    return Math.round(bytes * 100) / 100 + ' ' + sizes[i];
  }
  function renderResults(data){
    var r = $('#mimusa-results');
    if (!r.length) return;
    if (data.images && data.images.length){
      var html = '';
      data.images.forEach(function(img){
        html += '<div class="mimusa-item large"><div class="mimusa-meta"><img src="'+img.url+'"><div><div class="mimusa-name">'+img.file+'</div><div class="mimusa-size">'+fmtBytes(img.size)+'</div></div></div><div><span class="mimusa-tag">Optimizar</span></div></div>';
      });
      $('#mimusa-images .mimusa-body').html(html);
    } else {
      $('#mimusa-images .mimusa-body').html('<div class="mimusa-small">No se encontraron imágenes mayores a '+fmtBytes(data.thresholds.image_bytes)+'.</div>');
    }
    if (data.assets && data.assets.length){
      var html = '<table class="mimusa-table"><thead><tr><th>Tipo</th><th>Nombre</th><th>Ruta</th><th>Tamaño</th></tr></thead><tbody>';
      data.assets.forEach(function(a){
        html += '<tr><td>'+a.type.toUpperCase()+'</td><td>'+a.handle+'</td><td>'+a.path+'</td><td>'+fmtBytes(a.size)+'</td></tr>';
      });
      html += '</tbody></table>';
      $('#mimusa-assets .mimusa-body').html(html);
    } else {
      $('#mimusa-assets .mimusa-body').html('<div class="mimusa-small">No se encontraron CSS/JS por encima de '+fmtBytes(data.thresholds.asset_bytes)+'.</div>');
    }
    if (data.outdated_plugins && data.outdated_plugins.length){
      var html = '';
      data.outdated_plugins.forEach(function(p){
        html += '<div class="mimusa-item"><div class="mimusa-meta"><div><div class="mimusa-name">'+p.name+'</div><div class="mimusa-size">v'+p.version+' → v'+p.new_version+'</div></div></div><div><span class="mimusa-tag">Actualizar</span></div></div>';
      });
      $('#mimusa-plugins .mimusa-body').html(html);
    } else {
      $('#mimusa-plugins .mimusa-body').html('<div class="mimusa-small">No hay plugins pendientes de actualización.</div>');
    }
    if (data.db){
      var html = '<div class="mimusa-small">Tamaño total: '+fmtBytes(data.db.size)+'</div>';
      html += '<table class="mimusa-table"><thead><tr><th>Tabla</th><th>Tamaño</th></tr></thead><tbody>';
      data.db.tables.forEach(function(t){
        html += '<tr><td>'+t.name+'</td><td>'+fmtBytes(t.size)+'</td></tr>';
      });
      html += '</tbody></table>';
      $('#mimusa-db .mimusa-body').html(html);
    }
    if (data.suggestions && data.suggestions.length){
      var html = '';
      data.suggestions.forEach(function(s){
        html += '<div class="mimusa-suggestion">'+s+'</div>';
      });
      $('#mimusa-cwv .mimusa-body').html(html);
    }
    if (data.cwv && data.cwv.length){
      var html = '';
      data.cwv.forEach(function(s){
        html += '<div class="mimusa-suggestion">'+s+'</div>';
      });
      $('#mimusa-cwv .mimusa-body').append(html);
    }
  }
  $('#mimusa-scan').on('click', function(e){
    e.preventDefault();
    var btn = $(this);
    btn.prop('disabled', true).text('Analizando...');
    $.ajax({
      url: mimusa_ajax.ajax_url,
      method: 'POST',
      dataType: 'json',
      data: {action: 'mimusa_scan', nonce: mimusa_ajax.nonce},
      success: function(resp){
        if (resp && resp.success){
          renderResults(resp.data);
        } else {
          var msg = (resp && resp.data && resp.data.message) ? resp.data.message : 'Error desconocido';
          alert('Error: ' + msg);
        }
      },
      error: function(xhr){
        alert('Error en la petición. Código: ' + xhr.status);
      },
      complete: function(){
        btn.prop('disabled', false).text('Ejecutar análisis');
      }
    });
  });
});
