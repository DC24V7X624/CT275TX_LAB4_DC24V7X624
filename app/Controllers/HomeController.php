<?php

namespace App\Controllers;

use App\Models\Url;
use App\Models\Tag;

class HomeController extends Controller
{
    protected $db;

    public function __construct()
    {
        if (!AUTHGUARD()->isUserLoggedIn()) {
            redirect('/login');
        }
        parent::__construct();
        $this->db = PDO();
    }

    public function index()
    {
        $shortUrl = new Url($this->db);
        $tagModel = new Tag($this->db);
        $userId = AUTHGUARD()->user() ? AUTHGUARD()->user()->id : 1;


        $userUrls = $shortUrl->findByUser($userId);
        $userTags = $tagModel->findByUser($userId);

        
        $selectedTags = [];
        if (isset($_GET['tags'])) {
            if (is_array($_GET['tags'])) {
                $selectedTags = $_GET['tags'];
            } else {
                $selectedTags = [$_GET['tags']];
            }
        }


        if (!empty($selectedTags)) {
            $userUrls = array_filter($userUrls, function ($url) use ($selectedTags) {
                $currentTagNames = $url->getTagNames();
                return count(array_intersect($currentTagNames, $selectedTags));
            });
            $userUrls = array_values($userUrls);
        }


        $flashData = session_get_once('flash_data', []);
        $errors = $flashData['errors'] ?? [];
        $old = $flashData['old'] ?? [];
        $successMessage = session_get_once('success_message', '');
        $errorMessage = session_get_once('error_message', '');

        $this->sendPage('index', [
            'urls' => $userUrls,
            'tags' => $userTags,
            'selectedTags' => $selectedTags,
            'errors' => $errors,
            'old' => $old,
            'successMessage' => $successMessage,
            'errorMessage' => $errorMessage
        ]);
    }
}
