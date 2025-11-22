<script>
  $(function() {
    // Set return form action dynamically when opening the return modal
    $('.datatable').on('click', '.openReturnButton', function (e) {
      let id = $(this).data('id');
      let returnURL = "{{ route('students.borrowings.return', ':paramID') }}";
      returnURL = returnURL.replace(':paramID', id);
      $('#returnBorrowingForm').attr('action', returnURL);
      // clear note
      $('#returnBorrowingForm textarea[name="note"]').val('');
    });

    $('.datatable').on('click', '.showBorrowingButton', function (e) {
      let id = $(this).data('id');
      let showURL = "{{ route('api.v1.borrowings.show', ':paramID') }}";
      showURL = showURL.replace(':paramID', id);

      let input = $('#detailBorrowingModal :input').not('[type=hidden]').not('.btn-close').not('.close-button').not('[type=submit]');
      input.val('Sedang mengambil data..');

      $.ajax({
        url: showURL,
        method: 'GET',
        success: (res) => {
          $('#detailBorrowingModal #student_identification_number').val(res.data.student.identificationNumber);
          $('#detailBorrowingModal #student_name').val(res.data.student.name);
          $('#detailBorrowingModal #student_phone_number').val(res.data.student.phoneNumber);
          $('#detailBorrowingModal #program_study_name').val(res.data.student.programStudy);
          $('#detailBorrowingModal #school_class_name').val(res.data.student.schoolClass);

          // Handle items (multi-item borrowing) — render list items
          if (res.data.items && res.data.items.length > 0) {
            const html = res.data.items.map(i => '<li class="list-group-item">' + (i.commodity ? i.commodity.name : '-') + (i.quantity && i.quantity > 1 ? ' ('+i.quantity+')' : '') + '</li>').join('');
            $('#detailBorrowingModal #commodity_list').html(html);
          } else {
            const single = res.data.commodity ? res.data.commodity.name : '-';
            $('#detailBorrowingModal #commodity_list').html('<li class="list-group-item">'+single+'</li>');
          }
          $('#detailBorrowingModal #date').val(res.data.date);
          $('#detailBorrowingModal #time_start').val(res.data.timeStart);
          $('#detailBorrowingModal #time_end').val(res.data.timeEnd);
          $('#detailBorrowingModal #is_returned').val(res.data.isReturned);
          $('#detailBorrowingModal #note').val(res.data.note);
        },
        error: (err) => {
          Swal.fire(
            'Error',
            'Terjadi kesalahan, lapor kepada administrator!',
            'error'
          );

          $('#detailBorrowingModal').on('shown.bs.modal', () => {
            $('#detailBorrowingModal').modal('hide');
          });
        }
      });
    });

    $('.datatable').on('click', '.editBorrowingButton', function (e) {
      let id = $(this).data('id');
      let showURL = "{{ route('api.v1.borrowings.show', ':paramID') }}";
      let updateURL = "{{ route('students.borrowings.update', ':paramID') }}";
      showURL = showURL.replace(':paramID', id);
      updateURL = updateURL.replace(':paramID', id);

      let input = $('#editBorrowingModal :input').not('[type=hidden]').not('.btn-close').not('.close-button').not('[type=submit]');
      input.val('Sedang mengambil data..');

      $.ajax({
        url: showURL,
        method: 'GET',
        success: (res) => {
          $('#editBorrowingModal #student_identification_number').val(res.data.student.identificationNumber);
          $('#editBorrowingModal #student_name').val(res.data.student.name);
          $('#editBorrowingModal #student_phone_number').val(res.data.student.phoneNumber);
          $('#editBorrowingModal #program_study_name').val(res.data.student.programStudy);
          $('#editBorrowingModal #school_class_name').val(res.data.student.schoolClass);

          // For edit modal, render items as read-only list (student cannot change borrowed items)
          if (res.data.items && res.data.items.length > 0) {
            const html = res.data.items.map(i => '<li class="list-group-item">' + (i.commodity ? i.commodity.name : '-') + (i.quantity && i.quantity > 1 ? ' ('+i.quantity+')' : '') + '</li>').join('');
            $('#editBorrowingModal #commodity_list').html(html);
          } else {
            const single = res.data.commodity ? res.data.commodity.name : '-';
            $('#editBorrowingModal #commodity_list').html('<li class="list-group-item">'+single+'</li>');
          }
          $('#editBorrowingModal #time_start').val(res.data.timeStart);
          $('#editBorrowingModal #time_end').val(res.data.timeEnd);
          $('#editBorrowingModal #is_returned').val(res.data.isReturned);
          $('#editBorrowingModal #note').val(res.data.note);

          $('#editBorrowingModal form').attr('action', updateURL);
        },
        error: (err) => {
          Swal.fire(
            'Error',
            'Terjadi kesalahan, lapor kepada administrator!',
            'error'
          );

          $('#detailBorrowingModal').on('shown.bs.modal', () => {
            $('#detailBorrowingModal').modal('hide');
          });
        }
      });
    });

    // Dynamic items: add/remove rows in create modal
    function reindexItems() {
      $('#itemsContainer .item-row').each(function(i) {
        $(this).attr('data-index', i);
        $(this).find('select').attr('name', 'items['+i+'][commodity_id]');
        $(this).find('input[type="number"]').attr('name', 'items['+i+'][quantity]');
      });
    }

    $('#addItemButton').on('click', function() {
      const container = $('#itemsContainer');
      const idx = container.find('.item-row').length;
      // Build options from first select
      const firstSelect = container.find('select').first();
      const options = firstSelect.html();
      const row = $(
        '<div class="row mb-2 item-row" data-index="'+idx+'">' +
          '<div class="col-md-8">' +
            '<select name="items['+idx+'][commodity_id]" class="form-select" required>' +
              '<option value="">Pilih..</option>' + options +
            '</select>' +
          '</div>' +
          '<div class="col-md-3">' +
            '<input type="number" min="1" name="items['+idx+'][quantity]" class="form-control" value="1" required>' +
          '</div>' +
          '<div class="col-md-1 d-flex align-items-center">' +
            '<button type="button" class="btn btn-danger btn-sm remove-item">&times;</button>' +
          '</div>' +
        '</div>'
      );
      container.append(row);
      reindexItems();
    });

    $(document).on('click', '.remove-item', function() {
      $(this).closest('.item-row').remove();
      reindexItems();
    });
  });
</script>
