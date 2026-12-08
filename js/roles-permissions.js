function showToast(message, type = "success") {
    let toastEl = document.getElementById("toastMsg");
    if (!toastEl) return;
    toastEl.classList.remove("text-bg-success", "text-bg-danger");
    toastEl.classList.add(type === "success" ? "text-bg-success" : "text-bg-danger");
    toastEl.querySelector(".toast-body").innerText = message;
    let toast = new bootstrap.Toast(toastEl, { delay: 3000 });
    toast.show();
}

$(document).ready(function() {
    // Open Edit Role modal
    $(document).on("click", ".edit-role-btn", function(e) {
        e.preventDefault();
        let roleId = $(this).data("id");
        let roleName = $(this).data("name");
        let roleStatus = $(this).data("status");

        $("#editRoleId").val(roleId);
        $("#editRoleName").val(roleName);
        $("#editRoleStatus").prop("checked", roleStatus === "active");

        let modal = new bootstrap.Modal(document.getElementById("edit-role"));
        modal.show();
    });

    // Create Role Submit
    $("#createRoleForm").on("submit", function(e) {
        e.preventDefault();
        $("#saveRoleBtn").prop("disabled", true);
        $("#roleSpinner").removeClass("d-none");
        $("#roleBtnText").text("Creating...");

        $.ajax({
            url: "save_role.php",
            type: "POST",
            data: $(this).serialize(),
            dataType: "json",
            success: function(res) {
                if (res.success) {
                    showToast("Role created successfully!", "success");
                    setTimeout(() => { location.reload(); }, 600);
                } else {
                    showToast(res.msg || "Failed to create role", "danger");
                }
            },
            error: function() {
                showToast("Server error while creating role", "danger");
            },
            complete: function() {
                $("#saveRoleBtn").prop("disabled", false);
                $("#roleSpinner").addClass("d-none");
                $("#roleBtnText").text("Create Role");
            }
        });
    });

    // Update Role Submit
    $("#editRoleForm").on("submit", function(e) {
        e.preventDefault();
        $("#updateRoleBtn").prop("disabled", true);
        $("#editSpinner").removeClass("d-none");
        $("#editBtnText").text("Saving...");

        $.ajax({
            url: "update_role.php",
            type: "POST",
            data: $(this).serialize(),
            dataType: "json",
            success: function(res) {
                if (res.success) {
                    showToast("Role updated successfully!", "success");
                    setTimeout(() => { location.reload(); }, 600);
                } else {
                    showToast(res.msg || "Failed to update role", "danger");
                }
            },
            error: function() {
                showToast("Server error while updating role", "danger");
            },
            complete: function() {
                $("#updateRoleBtn").prop("disabled", false);
                $("#editSpinner").addClass("d-none");
                $("#editBtnText").text("Save Changes");
            }
        });
    });

    // Open Delete Role Modal
    $(document).on("click", ".delete-role-btn", function(e) {
        e.preventDefault();
        let roleId = $(this).data("id");
        let roleName = $(this).data("name");

        $("#deleteRoleId").val(roleId);
        $("#deleteRoleName").text(roleName);
        $("#deletePassword").val("");

        let modal = new bootstrap.Modal(document.getElementById("delete_modal"));
        modal.show();
    });

    // Confirm Delete Role Submit
    $("#deleteRoleForm").on("submit", function(e) {
        e.preventDefault();
        let btn = $("#btnDeleteRole");
        btn.prop("disabled", true).text("Deleting...");

        let roleId = $("#deleteRoleId").val();
        let password = $("#deletePassword").val();

        $.ajax({
            url: "delete_role.php",
            type: "POST",
            data: { id: roleId, password: password },
            dataType: "json",
            success: function(res) {
                if (res.success) {
                    showToast("Role deleted successfully!", "success");
                    setTimeout(() => { location.reload(); }, 600);
                } else {
                    showToast(res.message || "Incorrect password or cannot delete role", "danger");
                }
            },
            error: function() {
                showToast("Server connection error on deletion", "danger");
            },
            complete: function() {
                btn.prop("disabled", false).text("Confirm Delete");
            }
        });
    });
});
