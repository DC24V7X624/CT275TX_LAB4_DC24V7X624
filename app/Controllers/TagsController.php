<?php

namespace App\Controllers;

use App\Models\Tag;

class TagsController extends Controller
{
    protected $db;
    private Tag $tagModel;

    public function __construct()
    {
        if (!AUTHGUARD()->isUserLoggedIn()) {
            redirect('/login');
        }
        parent::__construct();
        $this->db = PDO();
        $this->tagModel = new Tag($this->db);
    }

    public function update()
    {
        $id = $_POST['id'] ?? 0;
        $name = trim($_POST['name'] ?? '');
        $userId = AUTHGUARD()->user()->id;

        if (empty($name)) {
            $_SESSION['error_message'] = "Tên nhãn không được để trống!";
            redirect('/');
        }

        
        if (!$this->tagModel->belongsToUser($id, $userId)) {
            $_SESSION['error_message'] = "Bạn không có quyền cập nhật nhãn này!";
            redirect('/');
        }

        if ($this->tagModel->update($id, $name)) {
            $_SESSION['success_message'] = "Cập nhật nhãn thành công!";
        } else {
            $_SESSION['error_message'] = "Cập nhật nhãn thất bại hoặc tên bị trùng.";
        }
        redirect('/');
    }

    public function delete()
    {
        $id = $_POST['id'] ?? 0;
        $userId = AUTHGUARD()->user()->id;

        if (!$this->tagModel->belongsToUser($id, $userId)) {
            $_SESSION['error_message'] = "Bạn không có quyền xóa nhãn này!";
            redirect('/');
        }

        if ($this->tagModel->delete($id)) {
            $_SESSION['success_message'] = "Xóa nhãn thành công!";
        } else {
            $_SESSION['error_message'] = "Xóa nhãn không thành công.";
        }
        redirect('/');
    }
}
