$('.DeleteReg').submit(function(e) {
    e.preventDefault();
    Swal.fire({
        title: '¿Estás seguro de querer eliminar el Registro?',
        text: "¡No podrás revertir esto!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: '¡Sí, eliminar Registro!'
    }).then((result) => {
        if (result.isConfirmed) {
            this.submit();
        }
    })
});

$('.DeleteFile').submit(function(e) {
    e.preventDefault();

    const form = this;

    Swal.fire({
        title: '¿Seguro que deseas eliminar este archivo?',
        text: 'Esta acción no se puede deshacer.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Sí, eliminar archivo',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            form.submit();
        }
    });
});