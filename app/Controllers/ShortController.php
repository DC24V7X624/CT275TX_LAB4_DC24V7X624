<?php

namespace App\Controllers;

use App\Models\Url;

class ShortUrlsController extends Controller
{
  private Url $shortUrl;
  protected $db;

  public function __construct()
  {
    if (!AUTHGUARD()->isUserLoggedIn()) {
      redirect('/login');
    }
    parent::__construct();
    $this->db = PDO();
    $this->shortUrl = new Url($this->db);
  }

  public function store()
  {
    $data = [
      'longUrl' => $_POST['longUrl'] ?? '',
      'userId'  => AUTHGUARD()->user()->id,
      'tags'    => $this->parseTags($_POST['tags'] ?? '')
    ];

    $errors = $this->shortUrl->validate($data);
    if (empty($errors)) {
      if ($this->shortUrl->create($data)) {
        $_SESSION['success_message'] = "Thêm URL rút gọn thành công!";
      } else {
        $_SESSION['error_message'] = "Đã xảy ra lỗi hệ thống khi thêm URL.";
      }
      redirect('/');
    } else {
      redirect('/', [
        'flash_data' => ['errors' => $errors, 'old' => $data]
      ]);
    }
  }

  public function update()
  {
    $id = $_POST['id'] ?? 0;
    // Bảo mật chống IDOR: findById đảm bảo bản ghi thuộc quyền sở hữu của userId đang đăng nhập
    $targetUrl = $this->shortUrl->findById($id, AUTHGUARD()->user()->id);

    if (!$targetUrl) {
      $_SESSION['error_message'] = "Không tìm thấy URL hoặc bạn không có quyền chỉnh sửa!";
      redirect('/');
    }

    $data = [
      'longUrl' => $_POST['longUrl'] ?? '',
      'tags'    => $this->parseTags($_POST['tags'] ?? '')
    ];

    $errors = $targetUrl->validate($data);
    if (empty($errors)) {
      if ($targetUrl->update($data)) {
        $_SESSION['success_message'] = "URL updated successfully!";
      } else {
        $_SESSION['error_message'] = "Cập nhật URL thất bại.";
      }
      redirect('/');
    } else {
      redirect('/', [
        'flash_data' => ['errors' => $errors, 'old' => array_merge($data, ['id' => $id])]
      ]);
    }
  }

  public function delete()
  {
    $id = $_POST['id'] ?? 0;
    // Bảo mật chống IDOR
    $targetUrl = $this->shortUrl->findById($id, AUTHGUARD()->user()->id);

    if (!$targetUrl) {
      $_SESSION['error_message'] = "Không có quyền xóa bản ghi này!";
      redirect('/');
    }

    if ($targetUrl->delete()) {
      $_SESSION['success_message'] = "Xóa URL rút gọn thành công!";
    } else {
      $_SESSION['error_message'] = "Xóa URL thất bại.";
    }
    redirect('/');
  }

  public function redirect($slug)
  {

    $urlRecord = $this->shortUrl->findBySlug($slug);
    if (!$urlRecord) {
      $this->sendNotFound();
      exit;
    }

    header("Location: " . $urlRecord->longUrl);
    exit;
  }

  private function parseTags(string $tagsString): array
  {
    if (empty($tagsString)) {
      return [];
    }
    $tags = array_map('trim', explode(',', $tagsString));
    $tags = array_filter($tags, function ($tag) {
      return !empty($tag);
    });
    return array_values($tags);
  }
}
