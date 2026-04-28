<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Response;
use App\globalUserMdl as globalUser;
use App\photoCameraMdl as photoMdl;
use App\videoCameraMdl as videoMdl;
use App\msgCenterMsgDataTbl as msgMdl;
use App\watermarkQueueMdl;
use App\wifiCameraMdl as wifiMdl;
use App\pabDataMdl;

use App\Http\Controllers\videoProcessingCtrl;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use carbon\Carbon;
use File;
use FFMpeg;
use Intervention\Image\Facades\Image;
// use Intervention\Image\ImageManagerStatic as Image;

use App\Http\Controllers\vfaCtrl;

class cameraCtrl extends Controller
{
    public function checking()
    {
        return 'checked';
    }
    public function saveEditImg(Request $req)
    {
        $photoUrl = $req->photo;
        $brightness = $req->brightness;
        $contrast = $req->contrast;
        $pid = $req->pid;
        $index = $req->index;

        $imagePath = str_replace('http://gmo021.cansportsvg.com', $_SERVER['DOCUMENT_ROOT'], $photoUrl);

        if (!file_exists($imagePath)) {
            return response()->json(['error' => 'Không tìm thấy hình ảnh'], 404);
        }

        $image = imagecreatefromjpeg($imagePath);

        $mappedBrightness = $brightness - 100;
        $mappedContrast = $contrast - 100;

        imagefilter($image, IMG_FILTER_BRIGHTNESS, $mappedBrightness);
        imagefilter($image, IMG_FILTER_CONTRAST, $mappedContrast);

        $newPhotoName = pathinfo($imagePath, PATHINFO_FILENAME) . '_copy.' . pathinfo($imagePath, PATHINFO_EXTENSION);
        $newImagePath = pathinfo($imagePath, PATHINFO_DIRNAME) . '/' . $newPhotoName;

        imagejpeg($image, $newImagePath);
        imagedestroy($image);

        $photoRecord = photoMdl::where('id', $pid)->first();

        if (!$photoRecord) {
            return response()->json(['error' => 'Không tìm thấy bản ghi hình ảnh'], 404);
        }

        $targetDirectory = $_SERVER['DOCUMENT_ROOT'] . '/api/storage/app/camera-storage/' . $photoRecord->ori_folder;

        if (!File::exists($targetDirectory)) {
            File::makeDirectory($targetDirectory, 0755, true);
        }

        $targetPath = $targetDirectory . '/' . $newPhotoName;
        File::copy($newImagePath, $targetPath);

        // Lấy dữ liệu ps_data và thêm đối tượng mới với _copy vào vị trí sau index
        $psData = json_decode($photoRecord->ps_data, true);

        // $newUrl = $photoUrl . $newPhotoName;
        // $newUrl = $photoUrl loại bỏ đuôi .jpg, png... + _copy + đuôi
        $newUrl = pathinfo($photoUrl, PATHINFO_DIRNAME) . '/' . pathinfo($photoUrl, PATHINFO_FILENAME) . '_copy.' . pathinfo($photoUrl, PATHINFO_EXTENSION);

        // Tạo đối tượng mới với các giá trị đã chỉ định
        $newObj = [
            "url" => null,
            "type" => "photo",
            "pos" => [
                "long" => null,
                "lat" => null,
            ],
            "newUrl" => $newUrl,
            "selected" => true,
            "deg" => 0,
        ];

        // Lấy dữ liệu ps_data và thêm đối tượng mới
        $psData = json_decode($photoRecord->ps_data, true);
        $psData[] = $newObj; // Thêm đối tượng mới vào cuối mảng

        // Lưu lại ps_data đã chỉnh sửa vào cơ sở dữ liệu
        $photoRecord->ps_data = json_encode($psData, JSON_UNESCAPED_SLASHES);
        $photoRecord->save();

        return response()->json([
            'message' => 'Hình ảnh đã được lưu và sao chép thành công',
            'new_image' => $newPhotoName,
            'target_path' => $targetPath,
            'updated_ps_data' => $psData, // Để kiểm tra kết quả trả về nếu cần
        ], 200);
    }

    public function doLogin(Request $req)
    {
        $query = globalUser::where('username', $req->username)->where('password', $req->password);
        if ($query->count()) {
            return collect($query->first())->except(['password'])->toJson();
        } else {
            return 'wrongPass';
        }
    }
    public function uploadData__(Request $req)
    {
        // Kiểm tra thư mục "camera-storage" tồn tại, nếu không thì tạo mới
        $folderPath = "camera-storage/{$req->folder}";
        if (!Storage::exists($folderPath)) {
            Storage::makeDirectory($folderPath);
        }
        $photosData = [];

        foreach ($req->data as $index => $item) {
            // Lưu ảnh
            if (isset($item['photo'])) {
                // Lấy nội dung base64 của ảnh
                $photoData = $item['photo'];

                // Tách phần tiền tố base64 để lấy định dạng file
                list($type, $photoData) = explode(';', $photoData);
                list(, $photoData) = explode(',', $photoData);
                $photoFile = base64_decode($photoData);

                $photoFileName = "photo-{$index}.jpg";

                Storage::disk('local')->put("{$folderPath}/{$photoFileName}", $photoFile);

                // Lưu ảnh vào mảng photosData
                $photosData[] = [
                    "url" => "{$folderPath}/{$photoFileName}",
                    "type" => "photo",
                    "pos" => json_decode($item['pos']) // Chuyển chuỗi JSON vị trí sang object
                ];
            }

            // Lưu video
            if (isset($item['video'])) {
                if ($req->hasFile("data.{$index}.video")) {
                    $videoFile = $req->file("data.{$index}.video");

                    $videoFileName = "video-{$index}.mp4";

                    Storage::disk('local')->putFileAs($folderPath, $videoFile, $videoFileName);

                    // Lưu video vào mảng photosData
                    $photosData[] = [
                        "url" => "{$folderPath}/{$videoFileName}",
                        "type" => "video",
                        "pos" => json_decode($item['pos']) // Chuyển chuỗi JSON vị trí sang object
                    ];
                }
            }
        }
        $photosDataJson = json_encode($photosData);

        $photoMdl = new photoMdl;
        $photoMdl->emp_id = $req->empid;
        $photoMdl->photos_data = $photosDataJson;
        $photoMdl->process_type = 'phone';
        $photoMdl->wm_mode = 'normal';
        $photoMdl->save();


        $vfa = new vfaCtrl();
        $request = new Request();
        $request->merge([
            'custom_data' => "[]",
            'app_code' => "vg-pab",
            'location' => "vg",
            'empno' => $req->empno,

        ]);
        $result = $vfa->getFlowUpdated($request);

        $listMailDept = [];

        if (isset($result['flow_data'][0]['managers'])) {
            $managers = $result['flow_data'][0]['managers'];

            // Lặp qua từng manager để lấy email
            foreach ($managers as $manager) {
                if (isset($manager['email'])) {
                    $listMailDept[] = $manager['email'];
                }
            }
        }


        $this->sendMsg($req->dept, count($photosData), $listMailDept, $req->email);

        return response()->json([
            'message' => 'Files uploaded successfully',
            'log' => $result,
            'listMailDept' => $listMailDept
        ]);
    }
    public function getSSIDAllowed(Request $req)
    {
        $wifiList = wifiMdl::all();
        return response()->json($wifiList);
    }
    public function uploadImages(Request $req)
    {
        // Tạo đường dẫn thư mục lưu trữ cho cả ảnh và video
        $folderPath = "camera-storage/{$req->folder}";
        if (!Storage::exists($folderPath)) {
            Storage::makeDirectory($folderPath);
        }

        $photosData = [];

        foreach ($req->data as $index => $item) {
            // Xử lý ảnh
            if (isset($item['photo'])) {
                $photoData = $item['photo'];
                list($type, $photoData) = explode(';', $photoData);
                list(, $photoData) = explode(',', $photoData);
                $photoFile = base64_decode($photoData);
                $photoFileName = "photo-{$index}.jpg";
                Storage::disk('local')->put("{$folderPath}/{$photoFileName}", $photoFile);

                // Lưu dữ liệu ảnh vào mảng
                $photosData[] = [
                    "url" => "{$folderPath}/{$photoFileName}",
                    "type" => "photo",
                    "pos" => json_decode($item['pos']),
                ];
            }
        }
        // Kiểm tra xem có video hay không
        $totalVideoCount = $req->input('totalVideoCount', 0);
        if ($totalVideoCount == 0) {
            $this->savePhotosDataToModel($req, $photosData);
            $this->sendEmailNotification($req->dept, $req->high_dept, count($photosData), $req->empno, $req->email);
        } else {
            // Nếu có video, lưu dữ liệu ảnh vào session
            session(['photosData' => $photosData]);
            session(['totalVideoCount' => $totalVideoCount]);
        }
        return response()->json(['message' => 'Images uploaded successfully']);
    }
    //Minh Tam
    public function getInfoByEmpNo(Request $req)
    {
        $empno = trim((string)$req->input('empno', ''));

        if ($empno === '') {
            return response()->json([
                'error' => 'Vui lòng truyền empno'
            ], 400);
        }

        // Kiểm tra empno có chữ không
        $hasLetter = preg_match('/[a-zA-Z]/', $empno);

        if ($hasLetter) {
            // Có chữ → tìm theo group_empno
            $user = globalUser::where('group_empno', $empno)->first();
        } else {
            // -------- XỬ LÝ EMPNO SỐ (5–6 CHỮ SỐ) --------
            $empnos = [$empno];
            $len = strlen($empno);

            // nếu có số 0 đầu và dài hơn 5 → tạo thêm fallback
            if ($len > 5 && str_starts_with($empno, '0')) {
                $trimmed = ltrim($empno, '0');

                // đảm bảo tối thiểu 5 số
                if (strlen($trimmed) < 5) {
                    $trimmed = str_pad($trimmed, 5, '0', STR_PAD_LEFT);
                }

                $empnos[] = $trimmed;
            }

            $empnos = array_values(array_unique($empnos));
            // --------------------------------------------

            $user = globalUser::whereIn('empno', $empnos)
                // ưu tiên empno đúng user nhập
                ->orderByRaw("CASE WHEN empno = ? THEN 0 ELSE 1 END", [$empno])
                ->first();
        }

        if (!$user) {
            return response()->json([
                'error' => 'User not found with empno: ' . $empno
            ], 404);
        }

        return response()->json([
            'id'           => $user->id,
            'username'     => $user->username,
            'password'     => $user->password,
            'name'         => $user->name,
            'email'        => $user->email,
            'empno'        => $user->empno,
            'group_empno'  => $user->group_empno,
            'high_dept'    => $user->high_dept,
            'language'     => $user->language,
            'dept'         => $user->dept,
            'active'       => $user->active,
        ]);
    }


    protected function savePhotosDataToModelAndroid2($req, $photosData)
    {
        $TenMinutesAgo = now()->subMinutes(10);
        $incomingFolder = $req->folder ?? null; // 👈 folder từ payload (Android đã gửi)

        $photoMdl = photoMdl::where('emp_id', $req->empid)
            ->where('updated_at', '>=', $TenMinutesAgo)
            ->latest('updated_at')
            ->first();

        $shouldCreateNew = true;

        if ($photoMdl && $incomingFolder) {
            // Thử suy ra folder của bản ghi hiện tại từ photos_data (không cần cột mới)
            $existing = json_decode($photoMdl->photos_data, true) ?? [];
            $existingFolder = null;

            if (!empty($existing)) {
                // Lấy url đầu tiên: "camera-storage/<folder>/file..."
                $url = $existing[0]['url'] ?? null;
                if (is_string($url)) {
                    // tách "camera-storage/" ra, lấy phần tiếp theo tới dấu '/'
                    $prefix = 'camera-storage/';
                    $pos = strpos($url, $prefix);
                    if ($pos !== false) {
                        $rest = substr($url, $pos + strlen($prefix));
                        $slash = strpos($rest, '/');
                        if ($slash !== false) {
                            $existingFolder = substr($rest, 0, $slash);
                        }
                    }
                }
            }

            // Nếu cùng folder thì merge; khác folder thì tạo bản ghi mới
            if ($existingFolder && $existingFolder === $incomingFolder) {
                $shouldCreateNew = false;
            }
        }

        if ($photoMdl && !$shouldCreateNew) {
            $existing = json_decode($photoMdl->photos_data, true) ?? [];
            $photoMdl->photos_data = json_encode(array_merge($existing, $photosData));
        } else {
            $photoMdl = new photoMdl;
            $photoMdl->emp_id = $req->empid;
            $photoMdl->photos_data = json_encode($photosData);
            $photoMdl->process_type = 'phone';
            $photoMdl->wm_mode = 'normal';
            // không cần cột folder, vì folder đã nằm trong path của url
        }

        $photoMdl->save();
    }
    protected function savePhotosDataToModelAndroid3($req, $photosData, $reasonText = null)
    {
        $TenMinutesAgo = now()->subMinutes(10);
        $incomingFolder = $req->folder ?? null;

        $photoMdl = photoMdl::where('emp_id', $req->empid)
            ->where('updated_at', '>=', $TenMinutesAgo)
            ->latest('updated_at')
            ->first();

        $shouldCreateNew = true;

        if ($photoMdl && $incomingFolder) {
            $existing = json_decode($photoMdl->photos_data, true) ?? [];
            $existingFolder = null;

            if (!empty($existing)) {
                $url = $existing[0]['url'] ?? null;
                if (is_string($url)) {
                    $prefix = 'camera-storage/';
                    $pos = strpos($url, $prefix);
                    if ($pos !== false) {
                        $rest = substr($url, $pos + strlen($prefix));
                        $slash = strpos($rest, '/');
                        if ($slash !== false) {
                            $existingFolder = substr($rest, 0, $slash);
                        }
                    }
                }
            }

            if ($existingFolder && $existingFolder === $incomingFolder) {
                $shouldCreateNew = false;
            }
        }

        if ($photoMdl && !$shouldCreateNew) {
            $existing = json_decode($photoMdl->photos_data, true) ?? [];
            $photoMdl->photos_data = json_encode(array_merge($existing, $photosData));

            // ✅ TEXT column: overwrite reason bằng string mới nếu có
            if (!is_null($reasonText)) {
                $photoMdl->reason = $reasonText;
            }
        } else {
            $photoMdl = new photoMdl;
            $photoMdl->emp_id = $req->empid;
            $photoMdl->photos_data = json_encode($photosData);
            $photoMdl->process_type = 'phone';
            $photoMdl->wm_mode = 'normal';

            // ✅ TEXT column: set reason (string)
            $photoMdl->reason = $reasonText;
        }

        $photoMdl->save();
    }


    public function uploadMediaForAndroidApp(Request $req)
    {
        $payloadJson = $req->input('payload');
        if (!$payloadJson) {
            return response()->json(['error' => 'Missing payload'], 400);
        }
        $payload = json_decode($payloadJson, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return response()->json(['error' => 'Invalid JSON in payload'], 400);
        }

        $folderPath = "camera-storage/" . ($payload['folder'] ?? 'default_folder');
        if (!Storage::exists($folderPath)) {
            Storage::makeDirectory($folderPath);
        }

        $mediaData = [];

        $data = $payload['data'] ?? [];
        foreach ($data as $index => $item) {
            if (isset($item['photo'])) {
                $photoData = $item['photo'];
                list($type, $photoData) = explode(';', $photoData);
                list(, $photoData) = explode(',', $photoData);
                $photoFile = base64_decode($photoData);

                $photoIndex = $item['index'] ?? $index;
                $photoFileName = "photo-{$photoIndex}.jpg";

                Storage::disk('local')->put("{$folderPath}/{$photoFileName}", $photoFile);

                $pos = $item['pos'] ?? null;
                if (is_string($pos)) {
                    $pos = json_decode($pos, true);
                }

                $mediaData[] = [
                    "url" => "{$folderPath}/{$photoFileName}",
                    "type" => "photo",
                    "pos" => $pos,
                ];
            }
        }

        if ($req->hasFile('videos')) {
            $videoFiles = $req->file('videos');
            $videoPosArray = $req->input('video_positions', []);
            $videoTimes = $req->input('video_times', []);

            foreach ($videoFiles as $videoIndex => $videoFile) {
                // ✅ Dùng tên gốc mà client gửi
                $originalName = $videoFile->getClientOriginalName();
                Storage::disk('local')->putFileAs($folderPath, $videoFile, $originalName);

                $pos = $videoPosArray[$videoIndex] ?? null;
                if (is_string($pos)) {
                    $decoded = json_decode($pos, true);
                    $pos = is_array($decoded) ? $decoded : null;
                }

                $mediaData[] = [
                    "url" => "{$folderPath}/{$originalName}",
                    "type" => "video",
                    "pos" => $pos,
                    "time_video" => $videoTimes[$videoIndex] ?? "",
                ];
            }
        }



        // Đảm bảo truyền đúng dữ liệu empid từ payload
        $fakeReqObj = (object) $payload;

        $this->savePhotosDataToModelAndroid($fakeReqObj, $mediaData);
        // $this->sendEmailNotification(
        //     $payload['dept'] ?? '',
        //     $payload['high_dept'] ?? '',
        //     count($mediaData),
        //     $payload['empno'] ?? '',
        //     $payload['email'] ?? ''
        // );        
        return response()->json(['message' => 'Images and videos uploaded successfully']);
    }
    public function uploadMediaForAndroidApp2(Request $req)
    {
        $payloadJson = $req->input('payload');
        if (!$payloadJson) {
            return response()->json(['error' => 'Missing payload'], 400);
        }
        $payload = json_decode($payloadJson, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return response()->json(['error' => 'Invalid JSON in payload'], 400);
        }

        $folderPath = "camera-storage/" . ($payload['folder'] ?? 'default_folder');
        if (!Storage::exists($folderPath)) {
            Storage::makeDirectory($folderPath);
        }

        $mediaData = [];

        $data = $payload['data'] ?? [];
        foreach ($data as $index => $item) {
            if (isset($item['photo'])) {
                $photoData = $item['photo'];
                list($type, $photoData) = explode(';', $photoData);
                list(, $photoData) = explode(',', $photoData);
                $photoFile = base64_decode($photoData);

                $photoIndex = $item['index'] ?? $index;
                $photoFileName = "photo-{$photoIndex}.jpg";

                Storage::disk('local')->put("{$folderPath}/{$photoFileName}", $photoFile);

                $pos = $item['pos'] ?? null;
                if (is_string($pos)) {
                    $pos = json_decode($pos, true);
                }

                $mediaData[] = [
                    "url" => "{$folderPath}/{$photoFileName}",
                    "type" => "photo",
                    "pos" => $pos,
                ];
            }
        }

        if ($req->hasFile('videos')) {
            $videoFiles = $req->file('videos');
            $videoPosArray = $req->input('video_positions', []);
            $videoTimes = $req->input('video_times', []);

            foreach ($videoFiles as $videoIndex => $videoFile) {
                // ✅ Dùng tên gốc mà client gửi
                $originalName = $videoFile->getClientOriginalName();
                Storage::disk('local')->putFileAs($folderPath, $videoFile, $originalName);

                $pos = $videoPosArray[$videoIndex] ?? null;
                if (is_string($pos)) {
                    $decoded = json_decode($pos, true);
                    $pos = is_array($decoded) ? $decoded : null;
                }

                $mediaData[] = [
                    "url" => "{$folderPath}/{$originalName}",
                    "type" => "video",
                    "pos" => $pos,
                    "time_video" => $videoTimes[$videoIndex] ?? "",
                ];
            }
        }



        // Đảm bảo truyền đúng dữ liệu empid từ payload
        $fakeReqObj = (object) $payload;

        $this->savePhotosDataToModelAndroid2($fakeReqObj, $mediaData);
        // $this->sendEmailNotification(
        //     $payload['dept'] ?? '',
        //     $payload['high_dept'] ?? '',
        //     count($mediaData),
        //     $payload['empno'] ?? '',
        //     $payload['email'] ?? ''
        // );        
        return response()->json(['message' => 'Images and videos uploaded successfully']);
    }
    public function uploadMediaForAndroidApp3(Request $req)
    {
        $payloadJson = $req->input('payload');
        if (!$payloadJson) {
            return response()->json(['error' => 'Missing payload'], 400);
        }

        $payload = json_decode($payloadJson, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return response()->json(['error' => 'Invalid JSON in payload'], 400);
        }

        $folderPath = "camera-storage/" . ($payload['folder'] ?? 'default_folder');
        if (!Storage::exists($folderPath)) {
            Storage::makeDirectory($folderPath);
        }

        $mediaData = [];
        $data = $payload['data'] ?? [];

        foreach ($data as $index => $item) {
            if (isset($item['photo'])) {
                $photoData = $item['photo'];
                list($type, $photoData) = explode(';', $photoData);
                list(, $photoData) = explode(',', $photoData);
                $photoFile = base64_decode($photoData);

                $photoIndex = $item['index'] ?? $index;
                $photoFileName = "photo-{$photoIndex}.jpg";

                Storage::disk('local')->put("{$folderPath}/{$photoFileName}", $photoFile);

                $pos = $item['pos'] ?? null;
                if (is_string($pos)) $pos = json_decode($pos, true);

                $mediaData[] = [
                    "url" => "{$folderPath}/{$photoFileName}",
                    "type" => "photo",
                    "pos" => $pos,
                ];
            }
        }

        if ($req->hasFile('videos')) {
            $videoFiles = $req->file('videos');
            $videoPosArray = $req->input('video_positions', []);
            $videoTimes = $req->input('video_times', []);

            foreach ($videoFiles as $videoIndex => $videoFile) {
                $originalName = $videoFile->getClientOriginalName();
                Storage::disk('local')->putFileAs($folderPath, $videoFile, $originalName);

                $pos = $videoPosArray[$videoIndex] ?? null;
                if (is_string($pos)) {
                    $decoded = json_decode($pos, true);
                    $pos = is_array($decoded) ? $decoded : null;
                }

                $mediaData[] = [
                    "url" => "{$folderPath}/{$originalName}",
                    "type" => "video",
                    "pos" => $pos,
                    "time_video" => $videoTimes[$videoIndex] ?? "",
                ];
            }
        }

        // ✅ reason TEXT = json string của array purpose
        $purpose = $payload['purpose'] ?? [];
        if (is_string($purpose)) {
            $decoded = json_decode($purpose, true);
            $purpose = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($purpose)) $purpose = [];

        $reasonText = json_encode($purpose, JSON_UNESCAPED_UNICODE);

        // Đảm bảo truyền đúng dữ liệu empid từ payload
        $fakeReqObj = (object) $payload;

        // ✅ truyền reasonText vào model
        $this->savePhotosDataToModelAndroid3($fakeReqObj, $mediaData, $reasonText);

        return response()->json(['message' => 'Images and videos uploaded successfully']);
    }

    public function notifyUploadComplete2(Request $request)
    {
        $payload = json_decode($request->getContent(), true);
        if (json_last_error() !== JSON_ERROR_NONE || !$payload) {
            return response()->json(['error' => 'Invalid JSON'], 400);
        }

        $empid = $payload['empid'] ?? null;
        $email = $payload['email'] ?? null;
        $folder = $payload['folder'] ?? null; // 👈 thêm
        $empno = $payload['empno'] ?? '';
        $dept = $payload['dept'] ?? '';
        $high_dept = $payload['high_dept'] ?? '';

        if (!$empid || !$email) {
            return response()->json(['error' => 'Missing empid or email'], 400);
        }

        $mediaCount = 0;

        // Lấy bản ghi mới nhất trong ~30 phút (tuỳ bạn), rồi đếm item trùng folder trong photos_data
        $ThirtyMinutesAgo = now()->subMinutes(30);
        $photoMdl = photoMdl::where('emp_id', $empid)
            ->where('updated_at', '>=', $ThirtyMinutesAgo)
            ->latest('updated_at')
            ->first();

        if ($photoMdl && $photoMdl->photos_data) {
            $media = json_decode($photoMdl->photos_data, true);
            if (is_array($media)) {
                if ($folder) {
                    $media = array_values(array_filter($media, function ($m) use ($folder) {
                        $url = $m['url'] ?? '';
                        return is_string($url) && strpos($url, "camera-storage/{$folder}/") === 0;
                    }));
                }
                $mediaCount = count($media);
            }
        }

        $this->sendEmailNotification(
            $dept,
            $high_dept,
            $mediaCount,
            $empno,
            $email
        );

        return response()->json(['message' => 'Notification email sent']);
    }

    public function notifyUploadComplete(Request $request)
    {
        $payload = json_decode($request->getContent(), true);

        if (json_last_error() !== JSON_ERROR_NONE || !$payload) {
            return response()->json(['error' => 'Invalid JSON'], 400);
        }

        $empid = $payload['empid'] ?? null;
        $email = $payload['email'] ?? null;
        $empno = $payload['empno'] ?? '';
        $dept = $payload['dept'] ?? '';
        $high_dept = $payload['high_dept'] ?? '';

        if (!$empid || !$email) {
            return response()->json(['error' => 'Missing empid or email'], 400);
        }

        $photoMdl = photoMdl::where('emp_id', $empid)->latest('updated_at')->first();

        $mediaCount = 0;
        if ($photoMdl && $photoMdl->photos_data) {
            $media = json_decode($photoMdl->photos_data, true);
            $mediaCount = is_array($media) ? count($media) : 0;
        }

        // ✅ Gửi email
        $this->sendEmailNotification(
            $dept,
            $high_dept,
            $mediaCount,
            $empno,
            $email
        );

        return response()->json(['message' => 'Notification email sent']);
    }


    protected function savePhotosDataToModelAndroid($req, $photosData)
    {
        $ThirtyMinutesAgo = now()->subMinutes(10);

        $photoMdl = photoMdl::where('emp_id', $req->empid)
            ->where('updated_at', '>=', $ThirtyMinutesAgo)
            ->latest('updated_at')
            ->first();

        if ($photoMdl) {
            $existing = json_decode($photoMdl->photos_data, true) ?? [];
            $photoMdl->photos_data = json_encode(array_merge($existing, $photosData));
        } else {
            $photoMdl = new photoMdl;
            $photoMdl->emp_id = $req->empid;
            $photoMdl->photos_data = json_encode($photosData);
            $photoMdl->process_type = 'phone';
            $photoMdl->wm_mode = 'normal';
        }

        $photoMdl->save();
    }

    //Minh Tam

    protected function savePhotosDataToModel($req, $photosData)
    {
        $photoMdl = new photoMdl;
        $photoMdl->emp_id = $req->empid; // Gán emp_id từ request
        $photoMdl->photos_data = json_encode($photosData); // Lưu dữ liệu ảnh
        $photoMdl->process_type = 'phone';
        $photoMdl->wm_mode = 'normal';
        $photoMdl->save();
    }

    public function uploadVideo(Request $req)
    {
        // Đường dẫn lưu trữ chung cho cả ảnh và video
        $folderPath = "camera-storage/{$req->folder}";
        if (!Storage::exists($folderPath)) {
            Storage::makeDirectory($folderPath);
        }

        // Kiểm tra xem file video đã được gửi lên chưa
        if ($req->hasFile('video')) {
            $videoFile = $req->file('video');
            $videoFileName = "video-{$req->index}.mp4"; // Lấy index từ request để đặt tên video

            // Lưu video vào thư mục
            Storage::disk('local')->putFileAs($folderPath, $videoFile, $videoFileName);

            // Lấy dữ liệu video từ session, đảm bảo không bị null
            $videosData = session()->has('videosData') ? session('videosData') : [];

            // Thêm thông tin video mới vào mảng session
            $videosData[] = [
                "url" => "{$folderPath}/{$videoFileName}",
                "type" => "video",
                "time_video" => $req->time_video ?? "",
                "pos" => json_decode($req->input('pos')),
            ];
            session(['videosData' => $videosData]);
            // Kiểm tra số lượng video đã upload
            $uploadedVideoCount = count($videosData);
            // Lấy tổng số video từ session, đảm bảo session luôn tồn tại
            $totalVideoCount = session()->has('totalVideoCount') ? session('totalVideoCount') : 0;
            // Kiểm tra nếu tất cả video đã được upload
            if ($uploadedVideoCount >= $totalVideoCount) {
                // Lấy dữ liệu hình ảnh từ session
                $photosData = session()->has('photosData') ? session('photosData') : [];
                $allMediaData = array_merge($photosData, $videosData);
                // Lưu vào photoMdl sau khi tất cả video đã upload
                $this->savePhotosDataToModel($req, $allMediaData);
                // Gửi email sau khi tất cả video đã được upload
                $this->sendEmailNotification($req->dept, $req->high_dept, count($allMediaData), $req->empno, $req->email);
                // Xóa session sau khi hoàn tất
                session()->forget('photosData');
                session()->forget('videosData');
                session()->forget('totalVideoCount');
                return response()->json(['message' => 'All files uploaded and email sent', 'isFinalUpload' => true]);
            }
            return response()->json(['message' => 'Video uploaded successfully', 'isFinalUpload' => false]);
        } else {
            return response()->json(['error' => 'No video file found'], 400);
        }
    }
    public function checkEmail(Request $req)
    {
        return $this->getListEmail($req->dept, $req->high_dept, '3', $req->empno, $req->email);
        // return [
        //     'dept' => $req->dept,
        //     'high_dept' => $req->high_dept,
        //     'fileCount' => '3',
        //     'empno' => $req->empno,
        //     'userEmail' => $req->email
        // ];
    }
    public function getListEmail($dept, $high_dept, $fileCount, $empno, $userEmail)
    {
        // Khởi tạo instance của vfaCtrl
        $vfaController = new vfaCtrl();

        // Tạo request với dữ liệu đã merge
        $request = new Request([
            'app_code' => "camera",
            'location' => "vg",
            'empno' => $empno,
            'custom_data' => json_encode([
                'custom_dept' => $dept,
                'custom_division' => $high_dept,
            ]),
        ]);
        // Gọi phương thức getFlowUpdated và xử lý phản hồi
        try {
            $result = $vfaController->getFlowUpdated($request);
            $dataFlow = $result->flow_data ?? [];
        } catch (\Exception $e) {
            // Xử lý lỗi
            $dataFlow = [];
            Log::error('Error fetching flow data: ' . $e->getMessage());
        }
        // return $dataFlow;
        // Lấy danh sách email từ flow data
        $listMailDept = [];
        if (!empty($dataFlow)) {
            foreach ($dataFlow as $flow) {
                foreach ($flow['managers'] ?? [] as $manager) {
                    // Thêm email của manager
                    if (isset($manager['email'])) {
                        $listMailDept[] = $manager['email'];
                    }

                    // Thêm email của deputies có status là true (kiểm tra trước khi truy cập 'status')
                    foreach ($manager['deputies'] ?? [] as $deputy) {
                        if (isset($deputy['email']) && isset($deputy['status']) && $deputy['status'] === true) {
                            $listMailDept[] = $deputy['email'];
                        }
                    }
                }
            }
        }
        return $listMailDept;
    }


    public function sendImgToSynologyChat_ok(Request $req)
    {
        $msgID = 'VG-EXPAT-LU-TEST';
        $publicBase = 'http://gmo021.cansportsvg.com/api/storage/app/'; // base public để đọc ảnh gốc

        // Lấy tham số mode/wmMode từ request
        $mode = $req->input('process_type', 'phone'); // 'pc' hoặc 'phone'...
        $wmMode = $req->input('wm_mode', 'normal');     // 'normal' hoặc giá trị khác
        $quality = 90;                                   // chất lượng JPEG đầu ra

        // Parse ps_data (JSON string)
        $psDataRaw = $req->input('ps_data', '[]');
        $psData = json_decode($psDataRaw, true);

        $wmUrls = []; // danh sách URL sau watermark

        if (json_last_error() === JSON_ERROR_NONE && is_array($psData)) {
            foreach ($psData as $item) {
                // Nếu chỉ muốn ảnh được chọn:
                if (isset($item['selected']) && !$item['selected']) {
                    continue;
                }

                $partial = $item['url'] ?? null; // ví dụ: camera-storage/046204-.../photo-0.jpg
                if (!$partial || !is_string($partial)) {
                    continue;
                }

                // Chuẩn hóa relative path
                $relativePath = ltrim(str_replace('\\', '/', $partial), '/');

                // URL ảnh gốc để đọc vào GD
                $sourceUrl = rtrim($publicBase, '/') . '/' . $relativePath;

                // Tên file đầu ra (thêm hậu tố -wm để không ghi đè ảnh gốc)
                $imgName = pathinfo($relativePath, PATHINFO_FILENAME) . '-wm';

                // Thư mục filesystem để GHI ảnh (không phải URL!)
                // => lưu cạnh ảnh gốc trong storage/app/<dir>
                $dirRel = trim(dirname($relativePath), '/');
                $outDirFS = storage_path('app/' . $dirRel);

                // Gọi watermark: HÀM TRẢ VỀ URL PUBLIC hoặc false nếu lỗi
                $url = $this->watermarkSendSyno($sourceUrl, $imgName, $outDirFS, null, null, $quality, $mode, $wmMode);
                if ($url) {
                    $wmUrls[] = $url;
                }
            }
        }

        // Ghép msg_url bằng dấu |
        $msgUrlsStr = !empty($wmUrls) ? implode('|', array_values(array_unique($wmUrls))) : null;

        // (Tuỳ chọn) Lưu vào DB
        msgMdl::insert([
            'msg_type' => 'm',
            'msg_method' => 'notify',
            'mail_template' => "msgCenterMailTemplate",
            'msg_subject' => 'VG camera review - send watermarked images to synology chat',
            'msg_body' => "",
            'msg_url' => $msgUrlsStr, // danh sách URL đã watermark
            'target' => $msgID,
            'mail_data' => null,
        ]);

        // TRẢ VỀ cho client: danh sách link do watermark trả về
        return response()->json([
            'watermarked_urls' => $wmUrls,
            'msg_url' => $msgUrlsStr,
            'count' => count($wmUrls),
            'ok' => true,
        ]);
    }



    public function sendEmailNotification($dept, $high_dept, $fileCount, $empno, $userEmail)
    {
        $vfaController = new vfaCtrl();

        // Tạo request với dữ liệu đã merge
        $request = new Request([
            'app_code' => "camera",
            'location' => "vg",
            'empno' => $empno,
            'custom_data' => json_encode([
                'custom_dept' => $dept,
                'custom_division' => $high_dept,
            ]),
        ]);
        // Gọi phương thức getFlowUpdated và xử lý phản hồi
        try {
            $result = $vfaController->getFlowUpdated($request);
            $dataFlow = $result->flow_data ?? [];
        } catch (\Exception $e) {
            // Xử lý lỗi
            $dataFlow = [];
            Log::error('Error fetching flow data: ' . $e->getMessage());
        }
        // return $dataFlow;
        // Lấy danh sách email từ flow data
        $listMailDept = [];
        if (!empty($dataFlow)) {
            // Log::info('Data flow retrieved successfully', ['dataFlow' => $dataFlow]);

            foreach ($dataFlow as $flow) {
                // Lọc chỉ lấy flow có lvl_code là "dept_manager"
                if (isset($flow['lvl_code']) && $flow['lvl_code'] === 'dept_manager') {
                    foreach ($flow['managers'] ?? [] as $manager) {
                        // Thêm email của manager nếu có
                        if (isset($manager['email'])) {
                            $listMailDept[] = $manager['email'];
                        }

                        // Thêm email của deputies nếu status === true
                        foreach ($manager['deputies'] ?? [] as $deputy) {
                            if (!empty($deputy['email']) && ($deputy['status'] ?? false) === true) {
                                $listMailDept[] = $deputy['email'];
                            }
                        }
                    }
                }
            }
        }

        $listMailDept = array_unique($listMailDept);
        $this->sendMsg($dept, $fileCount, $listMailDept, $userEmail);
    }


    public function sendMsg($dept, $photoNo, $listMailDept, $email)
    {
        $msgID = 'camera'; //'VG-EXPAT-'.$dept // 'VG-EXPAT-LU-TEST' 
        msgMdl::insert([
            'msg_type' => 'm',
            'msg_method' => 'both',
            'mail_template' => "msgCenterMailTemplate",
            'msg_subject' => 'VG camera review - Waiting management approval',
            'msg_body' => "Dear supervisor of $dept,<br>There was a batch of $photoNo photo/video(s) need your approval.<br>Please login to this link : http://gmo021.cansportsvg.com/camera/admin for further process.<br>Thanks",
            'target' => $msgID,
            'mail_data' => json_encode([ // Sử dụng json_encode thay vì JSON.stringify
                'to' => $listMailDept, // Danh sách email của quản lý
                'cc' => $email, // Email người gửi
                'bcc' => "lu.nguyen@spg-sportsgear.com",
                'subject' => 'VG camera review - Waiting management approval',
                'msgBody' => "Dear supervisor of $dept,<br>There was a batch of $photoNo photo/video(s) need your approval.<br>Please login to this link : http://gmo021.cansportsvg.com/camera/admin for further process.<br>Thanks",
            ]),

        ]);
    }
    public function addFootNote($fullLink, $fullName, $text, $desFolderPath)
    {
        $font = realpath('arial.ttf');
        $im = imagecreatefromjpeg($fullLink);
        $color = imagecolorallocate($im, 255, 255, 0);
        $colorBlack = imagecolorallocate($im, 0, 0, 0);
        imagettftext($im, 50, 0, 10 + 1, 65, $colorBlack, $font, $text);
        imagettftext($im, 50, 0, 10 + 1, 65, $colorBlack, $font, $text);
        imagettftext($im, 50, 0, 10, 65 + 1, $colorBlack, $font, $text);
        imagettftext($im, 50, 0, 10, 65 + 1, $colorBlack, $font, $text);
        imagettftext($im, 50, 0, 10, 65, $color, $font, $text);

        // Gen thumb
        $percent = 0.3; // 30%
        list($width, $height) = getimagesize($fullLink);
        $newwidth = $width * $percent;
        $newheight = $height * $percent;
        $thumb = imagecreatetruecolor($newwidth, $newheight);
        imagecopyresized($thumb, $im, 0, 0, 0, 0, $newwidth, $newheight, $width, $height);
        imagejpeg($thumb, "$desFolderPath/thumb_$fullName", 80);

        imagejpeg($im, "$desFolderPath/$fullName", 80);
        imagedestroy($im);
    }

    public function imgConvert($dataUrl)
    {
        $base64_image = $dataUrl;
        if (preg_match('/^data:image\/(\w+);base64,/', $base64_image)) {
            $data = substr($base64_image, strpos($base64_image, ',') + 1);
            $data = base64_decode($data);
            return $data;
        } else {
            return null;
        }
    }

    public function expatByHighDept(Request $req)
    {
        return collect(globalUser::where('high_dept', $req->high_dept)->where('position', 'expat')->where('app_roles', 'like', '%' . $req->app_roles . '%')->select(['id', 'username', 'dept', 'high_dept', 'position', 'app_roles', 'email'])->get())->toJson();
    }

    public function photoDashboardData(Request $req)
    {
        $thirtyDaysAgo = now()->subDays(45);
        // ===============================
        // 1. Query dữ liệu gốc (Tối ưu select các cột cần thiết)
        // ===============================
        $query = DB::connection('camera_db')->table('photos_tbl')
            ->join('user_db.user_tbl as userTbl', 'photos_tbl.emp_id', '=', 'userTbl.id')
            ->where('photos_tbl.created_at', '>=', $thirtyDaysAgo);
        if ($req->role === 'admin') {
            $query->select([
                'userTbl.id as eid',
                'photos_tbl.id as pid',
                'photos_tbl.id as xid',
                'photos_tbl.emp_id',
                'photos_tbl.process_type',
                'photos_tbl.wm_mode',
                'photos_tbl.photos_data',
                'photos_tbl.status',
                'photos_tbl.created_at',
                'photos_tbl.dept_logs',
                'photos_tbl.ps_logs',
                'photos_tbl.ori_folder',
                'photos_tbl.bcrypt_id',
                'photos_tbl.valid_until',
                'photos_tbl.reason',
                'userTbl.username',
                'userTbl.name',
                'userTbl.empno',
                'userTbl.dept',
                'userTbl.high_dept',
                'userTbl.email',
            ]);
        } else {
            $query->select([
                'userTbl.id as eid',
                'photos_tbl.id as pid',
                'photos_tbl.emp_id',
                'photos_tbl.process_type',
                'photos_tbl.wm_mode',
                'photos_tbl.photos_data',
                'photos_tbl.status',
                'photos_tbl.created_at',
                'photos_tbl.dept_logs',
                'photos_tbl.ps_logs',
                'photos_tbl.reason',
                'userTbl.username',
                'userTbl.name',
                'userTbl.empno',
                'userTbl.dept',
                'userTbl.high_dept',
                'userTbl.email',
            ])
                ->where('userTbl.high_dept', $req->high_dept);
        }
        $data = $query->orderBy('pid', 'desc')->get();
        // ===============================
        // 2. Gắn dataFlow cho từng item (Dùng Cache/Memoization) và đếm media
        // ===============================
        $vfaController = new vfaCtrl();
        $flowCache = []; // Bộ nhớ đệm trong một lần request
        foreach ($data as $item) {
            // Đếm số lượng ảnh và video
            $photosArr = json_decode($item->photos_data, true);
            $item->count_img = 0;
            $item->count_video = 0;
            if (is_array($photosArr)) {
                foreach ($photosArr as $media) {
                    $mType = $media['type'] ?? '';
                    if ($mType === 'photo') {
                        $item->count_img++;
                    } elseif ($mType === 'video') {
                        $item->count_video++;
                    }
                }
            }

            // Xóa các trường không cần thiết để giảm dung lượng response
            unset($item->photos_data);
            // unset($item->dept_logs);
            // unset($item->ps_logs);

            if (in_array($item->status, ['waiting', 'review'])) {
                $cacheKey = $item->empno; // Dùng empno làm key để cache
                if (!isset($flowCache[$cacheKey])) {
                    // Nếu chưa có trong cache thì mới gọi controller
                    $params = new Request([
                        'empno'       => $item->empno,
                        'app_code'    => 'camera',
                        'location'    => 'vg',
                        'custom_data' => json_encode([
                            'custom_dept'     => null,
                            'custom_division' => null,
                        ]),
                    ]);
                    try {
                        $flowResponse = $vfaController->getFlowUpdated($params);
                        $flowCache[$cacheKey] = $flowResponse->flow_data ?? [];
                    } catch (\Exception $e) {
                        $flowCache[$cacheKey] = [];
                    }
                }

                // Lấy từ cache ra
                $item->dataFlow = $flowCache[$cacheKey];
            } else {
                $item->dataFlow = [];
            }
        }
        // ===============================
        // 3. Return trực tiếp $data
        // ===============================
        return response()->json($data);
    }

    public function photoDashboardDataV2(Request $req)
    {
        $thirtyDaysAgo = now()->subDays(45);
        // ===============================
        // 1. Query dữ liệu gốc (Tối ưu select các cột cần thiết)
        // ===============================
        $query = DB::connection('camera_db')->table('photos_tbl')
            ->join('user_db.user_tbl as userTbl', 'photos_tbl.emp_id', '=', 'userTbl.id')
            ->where('photos_tbl.created_at', '>=', $thirtyDaysAgo);
        if ($req->role === 'admin') {
            $query->select([
                'userTbl.id as eid',
                'photos_tbl.id as pid',
                'photos_tbl.id as xid',
                'photos_tbl.emp_id',
                'photos_tbl.process_type',
                'photos_tbl.wm_mode',
                'photos_tbl.photos_data',
                'photos_tbl.status',
                'photos_tbl.created_at',
                'photos_tbl.dept_logs',
                'photos_tbl.ps_logs',
                'photos_tbl.ori_folder',
                'photos_tbl.bcrypt_id',
                'photos_tbl.valid_until',
                'photos_tbl.reason',
                'userTbl.username',
                'userTbl.name',
                'userTbl.empno',
                'userTbl.dept',
                'userTbl.high_dept',
                'userTbl.email',
            ]);
        } else {
            $query->select([
                'userTbl.id as eid',
                'photos_tbl.id as pid',
                'photos_tbl.emp_id',
                'photos_tbl.process_type',
                'photos_tbl.wm_mode',
                'photos_tbl.photos_data',
                'photos_tbl.status',
                'photos_tbl.created_at',
                'photos_tbl.dept_logs',
                'photos_tbl.ps_logs',
                'photos_tbl.reason',
                'userTbl.username',
                'userTbl.name',
                'userTbl.empno',
                'userTbl.dept',
                'userTbl.high_dept',
                'userTbl.email',
            ])
                ->where('userTbl.high_dept', $req->high_dept);
        }
        $data = $query->orderBy('pid', 'desc')->get();
        // ===============================
        // 2. Gắn dataFlow cho từng item (Dùng Cache/Memoization)
        // ===============================
        $vfaController = new vfaCtrl();
        $flowCache = []; // Bộ nhớ đệm trong một lần request
        foreach ($data as $item) {
            if (in_array($item->status, ['waiting', 'review'])) {
                $cacheKey = $item->empno; // Dùng empno làm key để cache
                if (!isset($flowCache[$cacheKey])) {
                    // Nếu chưa có trong cache thì mới gọi controller
                    $params = new Request([
                        'empno'       => $item->empno,
                        'app_code'    => 'camera',
                        'location'    => 'vg',
                        'custom_data' => json_encode([
                            'custom_dept'     => null,
                            'custom_division' => null,
                        ]),
                    ]);
                    try {
                        $flowResponse = $vfaController->getFlowUpdated($params);
                        $flowCache[$cacheKey] = $flowResponse->flow_data ?? [];
                    } catch (\Exception $e) {
                        $flowCache[$cacheKey] = [];
                    }
                }

                // Lấy từ cache ra
                $item->dataFlow = $flowCache[$cacheKey];
            } else {
                $item->dataFlow = [];
            }
        }
        // ===============================
        // 3. Return trực tiếp $data
        // ===============================
        return response()->json($data);
    }

    public function getDataById2(Request $req)
    {
        $query = DB::connection('camera_db')->table('photos_tbl')
            ->where('photos_tbl.id', $req->pid)
            ->select([
                'userTbl.id as eid',
                'photos_tbl.id as pid',
                'photos_tbl.id as xid',
                'photos_tbl.emp_id',
                'photos_tbl.process_type',
                'photos_tbl.wm_mode',
                'photos_tbl.photos_data',
                'photos_tbl.dept_data',
                'photos_tbl.ps_data',
                'photos_tbl.status',
                'photos_tbl.created_at',
                'photos_tbl.dept_logs',
                'photos_tbl.ps_logs',
                'photos_tbl.ori_folder',
                'photos_tbl.bcrypt_id',
                'photos_tbl.valid_until',
                'userTbl.username',
                'userTbl.name',
                'userTbl.empno',
                'userTbl.dept',
                'userTbl.high_dept',
                'userTbl.email',
                'userTbl.app_roles'
            ])
            ->join('user_db.user_tbl as userTbl', 'photos_tbl.emp_id', '=', 'userTbl.id')
            ->first();

        // Chuyển photos_data thành mảng
        $photosData = json_decode($query->photos_data, true);

        // Duyệt qua từng mục trong photos_data để kiểm tra các video
        foreach ($photosData as &$media) {
            if ($media['type'] === 'video') {
                // Đường dẫn tới file video
                $filePath = storage_path('app/' . $media['url']);

                // Lấy thời lượng video
                $media['duration'] = $this->getVideoDuration($filePath);
            }
        }

        // Gán lại photos_data với dữ liệu đã cập nhật
        $query->photos_data = json_encode($photosData);

        return collect($query)->toJson();
    }

    public function getVideoDuration($filePath)
    {
        // Kiểm tra xem file có tồn tại không
        if (file_exists($filePath)) {
            // Chạy lệnh ffprobe để lấy thời gian phát (duration)
            $cmd = "ffprobe -v error -show_entries format=duration -of default=noprint_wrappers=1:nokey=1 " . escapeshellarg($filePath);
            $duration = shell_exec($cmd);

            // Kiểm tra và trả về kết quả (nếu có)
            return floatval($duration);
        } else {
            return null; // File không tồn tại
        }
    }

    public function getDataById(Request $req)
    {
        $query = DB::connection('camera_db')->table('photos_tbl')
            ->where('photos_tbl.id', $req->pid)
            ->select([
                'userTbl.id as eid',
                'photos_tbl.id as pid',
                'photos_tbl.id as xid',
                'photos_tbl.emp_id',
                'photos_tbl.process_type',
                'photos_tbl.wm_mode',
                'photos_tbl.photos_data',
                'photos_tbl.dept_data',
                'photos_tbl.ps_data',
                'photos_tbl.status',
                'photos_tbl.created_at',
                'photos_tbl.dept_logs',
                'photos_tbl.ps_logs',
                'photos_tbl.ori_folder',
                'photos_tbl.bcrypt_id',
                'photos_tbl.valid_until',
                'userTbl.username',
                'userTbl.name',
                'userTbl.empno',
                'userTbl.dept',
                'userTbl.high_dept',
                'userTbl.email',
                'userTbl.app_roles'
            ])
            ->join('user_db.user_tbl as userTbl', 'photos_tbl.emp_id', '=', 'userTbl.id')
            ->first();

        return collect($query)->toJson();
    }
    public function videoDashboardData(Request $req)
    {
        // Depend on role to load all or just by dept
        switch ($req->role) {
            case 'admin':
                $query = DB::connection('camera_db')->table('video_tbl')
                    ->select([
                        'userTbl.id as eid',
                        'video_tbl.id as pid',
                        'video_tbl.id as xid',
                        'video_tbl.emp_id',
                        'video_tbl.process_type',
                        'video_tbl.video_data',
                        'video_tbl.status',
                        'video_tbl.created_at',
                        'video_tbl.dept_logs',
                        'video_tbl.ps_logs',
                        'video_tbl.ori_folder',
                        'video_tbl.bcrypt_id',
                        'video_tbl.valid_until',
                        'userTbl.username',
                        'userTbl.name',
                        'userTbl.empno',
                        'userTbl.dept',
                        'userTbl.high_dept',
                        'userTbl.email',
                        'userTbl.app_roles'
                    ])
                    ->join('user_db.user_tbl as userTbl', 'video_tbl.emp_id', '=', 'userTbl.id')
                    ->orderBy('pid', 'desc')
                    ->get();
                break;
            default:
                $query = DB::connection('camera_db')->table('video_tbl')
                    ->select([
                        'userTbl.id as eid',
                        'video_tbl.id as pid',
                        'video_tbl.id as xid',
                        'video_tbl.emp_id',
                        'video_tbl.process_type',
                        'video_tbl.wm_mode',
                        'video_tbl.video_data',
                        'video_tbl.status',
                        'video_tbl.created_at',
                        'video_tbl.dept_logs',
                        'video_tbl.ps_logs',
                        'userTbl.username',
                        'userTbl.name',
                        'userTbl.empno',
                        'userTbl.dept',
                        'userTbl.high_dept',
                        'userTbl.email',
                        'userTbl.app_roles'
                    ])
                    ->join('user_db.user_tbl as userTbl', 'video_tbl.emp_id', '=', 'userTbl.id')
                    ->orderBy('pid', 'desc')
                    ->where('userTbl.dept', $req->dept)->get();
                break;
        }
        return $query;
    }
    public function getVideosDataById(Request $req)
    {
        // return $req;
        $query = DB::connection('camera_db')->table('video_tbl')
            ->where('video_tbl.id', $req->pid)
            ->select([
                'userTbl.id as eid',
                'video_tbl.id as pid',
                'video_tbl.emp_id',
                'video_tbl.process_type',
                'video_tbl.wm_mode',
                'video_tbl.video_data',
                'video_tbl.dept_data',
                'video_tbl.ps_data',
                'video_tbl.status',
                'video_tbl.created_at',
                'video_tbl.dept_logs',
                'video_tbl.ps_logs',
                'video_tbl.ori_folder',
                'video_tbl.bcrypt_id',
                'video_tbl.valid_until',
                'userTbl.username',
                'userTbl.name',
                'userTbl.empno',
                'userTbl.dept',
                'userTbl.high_dept',
                'userTbl.email',
                'userTbl.app_roles'
            ])
            ->join('user_db.user_tbl as userTbl', 'video_tbl.emp_id', '=', 'userTbl.id')
            ->first();

        return collect($query)->toJson();
    }

    public function declineThisForm(Request $req)
    {
        if ($req->level === 'dept') {
            $col = 'dept_logs';
        } else {
            $col = 'ps_logs';
        }
        photoMdl::find($req->id)->update([
            'status' => 'decline',
            $col => json_encode($req->logs),
        ]);
        return 'declined';
    }

    public function reviewApproval(Request $req)
    {
        // update status / dept_selected_photos
        // Notify to PS admin / deputy
        // MSG ID VG-CAM-ADMIN
        // var_dump($req->all());
        photoMdl::find($req->id)->update([
            'status' => $req->status,
            'dept_data' => json_encode($req->dept_data),
            'dept_logs' => json_encode($req->dept_logs),
            'photos_data' => json_encode($req->photos_data),
        ]);
        return 'updated';
    }

    public function adminApproval(Request $req)
    {
        // $validUntil = Carbon::now()->addHour($req->validHour)->format('Y-m-d H:i:s');
        $validUntil = Carbon::now()->addDay()->format('Y-m-d H:i:s');
        $folderName = gmdate('Y-m-d-his', time());
        $outputFolder = 'storage/app/camera-storage/' . $folderName;
        $bcrypt_id = Str::random(20);
        if (!is_dir($outputFolder)) {
            mkdir($outputFolder);
        }

        $imageExtensions = ['jpg', 'jpeg', 'png'];
        foreach ($req->photos as $k => $v) {
            // Lấy phần mở rộng của file
            $fileExtension = strtolower(pathinfo($v, PATHINFO_EXTENSION));

            // Nếu là ảnh thì mới xử lý watermark
            // if(in_array($fileExtension, $imageExtensions)){
            //     $this->watermark($v, $k, $outputFolder, null, null, 80, $req->mode, $req->wm_mode);
            // } else {
            // }
            copy($v, $outputFolder . '/' . basename($v));
        }

        // foreach($req->photos as $k => $v){
        //     $this->watermark($v,$k,$outputFolder,null,null,80,$req->mode,$req->wm_mode);
        // }

        // $this->zipFolder($outputFolder,$outputFolder.'.zip');

        photoMdl::find($req->id)->update([
            'status' => $req->status,
            'ps_data' => json_encode($req->ps_data),
            'ps_logs' => json_encode($req->ps_logs),
            'bcrypt_id' => $bcrypt_id,
            'ori_folder' => $folderName,
            'valid_until' => $validUntil,
        ]);

        return collect(["bcrypt_id" => $bcrypt_id, "valid_until" => $validUntil])->toJson();
    }

         public function adminApprovalV2(Request $req)
    {
        $validUntil = Carbon::now()->addDay()->format('Y-m-d H:i:s');
        $folderName = gmdate('Y-m-d-his', time());
        
        // Sử dụng storage_path để đảm bảo đường dẫn vật lý chính xác trên server
        $relativeOutputFolder = 'camera-storage/' . $folderName;
        $absoluteOutputFolder = storage_path('app/' . $relativeOutputFolder);
        
        $bcrypt_id = Str::random(20);
        
        // Tạo thư mục nếu chưa tồn tại
        if (!is_dir($absoluteOutputFolder)) {
            mkdir($absoluteOutputFolder, 0775, true);
        }

        foreach ($req->photos as $k => $v) {
            // Tự động nhận diện và làm sạch đường dẫn từ Client gửi lên
            // Loại bỏ các tiền tố URL hoặc đường dẫn ảo để lấy đường dẫn tương đối trong storage/app
            $cleanPath = str_replace(['/api/storage/app/', 'storage/app/'], '', $v);
            
            // Tìm đường dẫn vật lý thực tế trên server
            $sourcePath = storage_path('app/' . $cleanPath);

            if (file_exists($sourcePath)) {
                copy($sourcePath, $absoluteOutputFolder . '/' . basename($v));
            }
        }

        photoMdl::find($req->id)->update([
            'status' => $req->status,
            'ps_data' => json_encode($req->ps_data),
            'ps_logs' => json_encode($req->ps_logs),
            'bcrypt_id' => $bcrypt_id,
            'ori_folder' => $folderName,
            'valid_until' => $validUntil,
        ]);

        return collect(["bcrypt_id" => $bcrypt_id, "valid_until" => $validUntil])->toJson();
    }
    public function watermark($fullUrl, $imgName, $outputFolder, $textColor, $text, $quality, $mode, $wmMode)
    {
        $save_watermark_photo_address = $outputFolder . '/' . $imgName . '.jpg';

        $inputImgSize = getimagesize($fullUrl);
        $iWidth = $inputImgSize[0];
        if ($mode === 'pc') {
            if ($wmMode === 'normal') {
                $scalestamp = imagecreatefrompng('http://gmo021.cansportsvg.com/api/public/wm/wm-pc.png');
            } else {
                $scalestamp = imagecreatefrompng('http://gmo021.cansportsvg.com/api/public/wm/wm-pl.png');
            }
        } else {
            $scalestamp = imagecreatefrompng('http://gmo021.cansportsvg.com/api/public/wm/wm.png');
        }
        $im = imagecreatefromjpeg($fullUrl);
        $stamp = imagescale($scalestamp, $iWidth);

        $marge_right = 0;
        $marge_bottom = 0;
        $sx = imagesx($stamp);
        $sy = imagesy($stamp);

        imagecopy($im, $stamp, imagesx($im) - $sx - $marge_right, imagesy($im) - $sy - $marge_bottom, 0, 0, imagesx($stamp), imagesy($stamp));

        imagejpeg($im, $save_watermark_photo_address, $quality);
        imagedestroy($im);
    }

    public function zipFolder($folderUrlToZip, $zipFileName)
    {
        $zip = new \ZipArchive;
        $zip->open($zipFileName, \ZipArchive::CREATE);
        foreach (glob($folderUrlToZip . "/*") as $file) {
            $zip->addFile($file, basename($file));
        }
        $zip->close();
    }

    public function download($id)
    {
        $rName = Str::random(10);
        $query = photoMdl::where('bcrypt_id', $id)->select(['id', 'ori_folder', 'bcrypt_id', 'valid_until']);
        if ($query->count()) {
            $query = $query->first();
            $t = Carbon::parse($query->valid_until);
            $now = Carbon::now();
            // lessThanOrEqualTo()
            if ($now->lte($t)) {
                $fileName = 'camera-storage/' . $query->ori_folder . '.zip';
                Storage::copy($fileName, "camera-temp/$rName.zip");
                return response()->download("storage/app/camera-temp/$rName.zip")->deleteFileAfterSend(true);
            } else {
                echo '<h3 style="color: red; text-align: center">Your download link has been expired [' . $query->valid_until . ']. Please contact PS Deparment to extend the download time.</h3>';
            }
        } else {
            echo '<h3 style="color: red; text-align: center">WRONG ID, PLEASE ACCESS THIS LINK WITH THE LATEST ID</h3>';
        }
    }
    public function updateValidTime(Request $req)
    {
        $validUntil = Carbon::now()->addHour($req->validHour);
        $newTime = $validUntil->format('Y-m-d H:i:s');
        photoMdl::find($req->id)->update([
            'valid_until' => $newTime
        ]);
        return $newTime;
    }


    ///// video

    public function reviewApprovalVideo(Request $req)
    {
        videoMdl::find($req->id)->update([
            'status' => $req->status,
            'dept_data' => json_encode($req->dept_data),
            'dept_logs' => json_encode($req->dept_logs),
            'video_data' => json_encode($req->video_data),
        ]);
        return 'updated';
    }
    public function adminApprovalVideo(Request $req)
    {
        // $validUntil = Carbon::now()->addHour($req->validHour)->format('Y-m-d H:i:s');
        $validUntil = Carbon::now()->addHour($req->validHour)->addDay()->format('Y-m-d H:i:s');

        $folderName = $req->empno . "-" . gmdate('Y-m-d-his', time());
        $outputFolder = 'storage/app/camera/video/' . $folderName;

        if (!is_dir($outputFolder)) {
            mkdir($outputFolder, 0777, true);
        }

        // Di chuyển các video vào thư mục $outputFolder
        foreach ($req->ps_data as $data) {
            if ($data['selected']) {
                $currentPath = $data['url'];
                $newPath = $outputFolder . '/' . basename($currentPath);
                if (file_exists($currentPath)) {
                    rename($currentPath, $newPath);
                }
            }
        }
        $zipFileName = $outputFolder . '.zip';
        $this->zipFolderVideo($outputFolder, $zipFileName);

        videoMdl::find($req->id)->update([
            'status' => $req->status,
            'ps_data' => json_encode($req->ps_data),
            'ps_logs' => json_encode($req->ps_logs),
            'bcrypt_id' => $outputFolder,
            'ori_folder' => $folderName,
            'valid_until' => $validUntil,
        ]);

        return response()->json([
            'bcrypt_id' => $outputFolder,
            'valid_until' => $validUntil
        ]);
    }
    public function zipFolderVideo($folderUrlToZip, $zipFileName)
    {
        $zip = new \ZipArchive;
        if ($zip->open($zipFileName, \ZipArchive::CREATE) === TRUE) {
            foreach (glob($folderUrlToZip . "/*") as $file) {
                $zip->addFile($file, basename($file));
            }
            $zip->close();
        } else {
            // Xử lý lỗi nếu không thể tạo file zip
            return response()->json(['error' => 'Không thể tạo file zip'], 500);
        }
    }

    public function checkExistInTblWMVideo(Request $req)
    {
        $urls = $req->urls;
        $results = [];

        foreach ($urls as $url) {
            // Lấy tên file video từ URL (bỏ phần camera-storage/)
            $videoFile = str_replace('camera-storage/', '', $url);

            // Tìm bản ghi trong bảng watermarkQueueMdl với videoFile trích xuất từ request
            $watermarkRecord = watermarkQueueMdl::whereRaw("JSON_UNQUOTE(JSON_EXTRACT(request, '$.videoFile')) = ?", [$videoFile])
                ->first();

            if ($watermarkRecord) {
                // Kiểm tra nếu cột download_link khác null
                if (!is_null($watermarkRecord->download_link)) {
                    $results[] = [
                        'url' => $url,
                        'watermarked' => true,
                        'download_link_wm' => $watermarkRecord->download_link // Thêm download_link vào kết quả
                    ];
                } else {
                    $results[] = [
                        'url' => $url,
                        'watermarked' => false,
                        'download_link_wm' => null // Nếu không có giá trị thì để null
                    ];
                }
            } else {
                $results[] = [
                    'url' => $url,
                    'watermarked' => false,
                    'download_link_wm' => null
                ];
            }
        }

        return response()->json($results);
    }

    public function watermarkSendSyno11111(string $fullUrl, string $imgName, string $outputFolder, int $quality, string $mode, string $wmMode, string $empno)
    {
        // đảm bảo thư mục tồn tại
        if (!is_dir($outputFolder)) {
            @mkdir($outputFolder, 0775, true);
        }

        // Đường lưu & URL public
        $savePath = rtrim($outputFolder, '/\\') . '/' . $imgName . '.jpg';
        $storageRoot = rtrim(storage_path('app'), '/\\');
        $publicBase = 'http://gmo021.cansportsvg.com/api/storage/app';
        $relativeOut = ltrim(str_replace([$storageRoot, '\\'], ['', '/'], $outputFolder), '/');
        $publicUrl = rtrim($publicBase, '/') . '/' . $relativeOut . '/' . $imgName . '.jpg';

        // 1) Mở ảnh nguồn
        $img = @Image::make($fullUrl);
        if (!$img) {
            // fallback đọc qua filesystem nếu URL không mở được
            // thử đoán relative từ outputFolder (cùng thư mục)
            $basenameNoExt = preg_replace('~\-wm$~', '', $imgName); // nếu imgName = photo-0-wm thì bỏ -wm
            $tryRel = trim($relativeOut, '/') . '/' . $basenameNoExt . '.jpg';
            $tryFs = storage_path('app/' . $tryRel);
            if (is_file($tryFs)) {
                $img = @Image::make($tryFs);
            }
        }
        if (!$img)
            return false;

        // Auto-orient & kích thước
        $img->orientate();
        $w = $img->width();

        // 2) Tạo tile watermark bằng renderPhotoWmV2 (loc = "vg")
        $nowStr = date('Y-m-d H:i:s');
        $tileName = self::renderPhotoWmV2($empno, $nowStr, 'vg'); // <-- theo yêu cầu
        $tileFs = storage_path('app/mklink_wm/wm-img/' . $tileName . '.png');

        if (!is_file($tileFs)) {
            // không có tile => lỗi
            return false;
        }

        // 3) Widen tile & fill
        $tileSize = (int) ceil($w / 3);
        $tile = Image::make($tileFs)->widen($tileSize);
        $img->fill($tile);

        // 4) Lưu và trả URL
        $ok = $img->save($savePath, (int) $quality);
        return $ok ? $publicUrl : false;
    }
    public static function renderPhotoWmV211111($empno, $time, $loc, $inputText = null, $insType = null)
    {
        $factoryCode = $loc;
        $cSize = 2048;

        switch ($inputText) {
            case 'botWm':
                $fontSize = 320;
                break;
            case 'BOT-WM':
                $fontSize = 300;
                break;
            default:
                $fontSize = 350;
                break;
        }

        $yRatio = $fontSize * 0.35;
        $textOpacity = 0.3;
        $img = Image::canvas($cSize, $cSize);

        // watermark chính
        if ($inputText != 'wmPl') {
            // ↓ Điều chỉnh fontSize riêng cho factoryCode nếu là "Custom Check Only"
            // $factoryFontSize = ($factoryCode === "Custom Check Only") ? $fontSize * 0.5 : $fontSize;
            $length = mb_strlen($factoryCode);
            // $factoryFontSize = ($length > 8)? $fontSize * 0.4 : (($length > 4) ? $fontSize * 0.7 : $fontSize);
            if ($length > 8) {
                $factoryFontSize = $fontSize * 0.4;
            } elseif ($length > 4 && $length <= 8) {
                $factoryFontSize = $fontSize * 0.7;
            } else {
                $factoryFontSize = $fontSize;
            }

            $img->text($factoryCode, $cSize / 2, ($cSize / 2) + ($yRatio), function ($font) use ($factoryFontSize, $textOpacity) {
                $font->file(realpath('Roboto-Bold.ttf'));
                $font->align('center');
                $font->size($factoryFontSize);
                $font->color([255, 255, 255, $textOpacity]);
            });
        }

        $date = date('y-m-d H:i', strtotime($time));

        switch ($inputText) {
            case 'wmPl':
                $ftSize = 85;
                $ftText1 = $insType == 'indo' ? 'INDO Inspection , To KSO Only' : 'MEXICO - Labeling Proof';
                $space = $ftText1 . '               ';
                break;

            case 'botWm':
                $ftSize = $fontSize * 0.24;
                $ftText1 = $empno . '  ' . $date;
                $space = $ftText1 . '                       ';
                break;

            default:
                $ftSize = $fontSize * 0.28;
                $ftText1 = $empno . '  ' . $date;
                $space = $ftText1 . '                     ';
                break;
        }

        $space .= $ftText1;

        // Text watermark với góc nghiêng
        $img->text($space, 1024, 1024, function ($font) use ($ftSize, $textOpacity) {
            $font->file(realpath('Roboto-Bold.ttf'));
            $font->size($ftSize);
            $font->color([255, 255, 255, $textOpacity]);
            $font->align('center');
            $font->angle(45);
        });

        $img->text($space, 1024, 1024, function ($font) use ($ftSize, $textOpacity) {
            $font->file(realpath('Roboto-Bold.ttf'));
            $font->size($ftSize);
            $font->color([255, 255, 255, $textOpacity]);
            $font->align('center');
            $font->angle(-45);
        });

        $imageName = $empno . '-' . date("Ymd-hisA");
        $img->save("storage/app/mklink_wm/wm-img/" . $imageName . ".png", 97);

        return $imageName;
    }




    public function sendImgToSynologyChat(Request $req)
    {
        // $msgID = 'VG-EXPAT-LU-TEST';
        $msgID = 'CAMERA-APPROVED-' . $req->empno;
        // Public base cho ảnh đọc qua HTTP (chỉ fallback)
        $publicBase = 'http://gmo021.cansportsvg.com/api/storage/app/';

        // Tham số từ request
        $mode = $req->input('process_type', 'phone');   // 'pc' | 'phone'
        $wmMode = $req->input('wm_mode', 'normal');       // 'normal' | ...
        $quality = 90;
        $empno = (string) $req->input('empno', '');

        // Parse ps_data 
        $psData = json_decode($req->input('ps_data', '[]'), true);

        $wmUrls = [];

        // ====== TỐI ƯU: tạo tile watermark 1 lần / request ======
        // Nếu muốn giữ đúng hành vi "mỗi ảnh 1 timestamp" như code cũ, bật lại flag sau:
        $perImageTime = false; // true = mỗi ảnh tạo 1 tile theo "now" riêng; false = 1 tile dùng chung cho cả request

        // Chuẩn bị tile theo "now" của toàn request (nhanh nhất)
        $tileFs = null;
        if (!$perImageTime) {
            $nowStr = date('Y-m-d H:i:s');
            $tileName = self::renderPhotoWmV2($empno, $nowStr, 'vg'); // có cache theo (empno, time)
            $tileFs = storage_path('app/mklink_wm/wm-img/' . $tileName . '.png');

            if (!is_file($tileFs)) {
                // Không tạo được tile => trả sớm
                return response()->json([
                    'watermarked_urls' => [],
                    'msg_url' => null,
                    'count' => 0,
                    'ok' => false,
                    'error' => 'Cannot create watermark tile',
                ], 500);
            }
        }

        // Dedupe ảnh để không xử lý trùng
        $seen = [];

        if (json_last_error() === JSON_ERROR_NONE && is_array($psData)) {
            foreach ($psData as $item) {
                // nếu chỉ lấy ảnh được chọn
                if (isset($item['selected']) && !$item['selected']) {
                    continue;
                }

                $partial = $item['url'] ?? null; // vd: camera-storage/046204-.../photo-0.jpg
                if (!$partial || !is_string($partial)) {
                    continue;
                }

                // chuẩn hóa relative path
                $relativePath = ltrim(str_replace('\\', '/', $partial), '/');

                // khử trùng lặp
                if (isset($seen[$relativePath])) {
                    continue;
                }
                $seen[$relativePath] = true;

                // tên file output (thêm -wm)
                $imgName = pathinfo($relativePath, PATHINFO_FILENAME) . '-wm';

                // thư mục filesystem để GHI (cùng thư mục ảnh gốc)
                $dirRel = trim(dirname($relativePath), '/');
                $outDirFS = storage_path('app/' . $dirRel);

                // Nếu giữ hành vi cũ (mỗi ảnh có timestamp riêng) thì tạo tile cho từng ảnh
                $tileFsForThisImage = $tileFs;
                if ($perImageTime) {
                    $nowStrEach = date('Y-m-d H:i:s');
                    $tileNameEach = self::renderPhotoWmV2($empno, $nowStrEach, 'vg'); // có cache theo giây
                    $tileFsForThisImage = storage_path('app/mklink_wm/wm-img/' . $tileNameEach . '.png');
                    if (!is_file($tileFsForThisImage)) {
                        continue;
                    }
                }

                // Gọi watermark (ưu tiên đọc FS, fallback HTTP)
                $url = $this->watermarkSendSyno(
                    $relativePath,
                    $imgName,
                    $outDirFS,
                    $quality,
                    $mode,
                    $wmMode,
                    $empno,
                    $tileFsForThisImage,
                    $publicBase
                );

                if ($url) {
                    $wmUrls[] = $url;
                }
            }
        }

        // Ghép msg_url bằng | (đã unique)
        $wmUrls = array_values(array_unique($wmUrls));
        $msgUrlsStr = !empty($wmUrls) ? implode('|', $wmUrls) : null;

        // Lưu DB (giữ nguyên)
        msgMdl::insert([
            'msg_type' => 'm',
            'msg_method' => 'notify',
            'mail_template' => "msgCenterMailTemplate",
            'msg_subject' => 'VG camera review - send watermarked images to synology chat',
            'msg_body' => "",
            'msg_url' => $msgUrlsStr,
            'target' => $msgID,
            'mail_data' => null,
        ]);

        // Trả về cho client link ảnh đã watermark
        return response()->json([
            'watermarked_urls' => $wmUrls,
            'msg_url' => $msgUrlsStr,
            'count' => count($wmUrls),
            'ok' => true,
        ]);
    }

    /**
     * Tối ưu: Ưu tiên đọc ảnh nguồn từ filesystem; dùng sẵn tile đã tạo; giảm I/O & HTTP
     */
    public function watermarkSendSyno(
        string $relativePath,
        string $imgName,
        string $outputFolder,
        int $quality,
        string $mode,
        string $wmMode,
        string $empno,
        string $tileFs,
        string $publicBase
    ) {
        // đảm bảo thư mục tồn tại
        if (!is_dir($outputFolder)) {
            @mkdir($outputFolder, 0775, true);
        }

        // Đường lưu & URL public
        $savePath = rtrim($outputFolder, '/\\') . '/' . $imgName . '.jpg';
        $storageRoot = rtrim(storage_path('app'), '/\\');
        $relativeOut = ltrim(str_replace([$storageRoot, '\\'], ['', '/'], $outputFolder), '/');
        $publicUrl = rtrim($publicBase, '/') . '/' . $relativeOut . '/' . $imgName . '.jpg';

        // 1) Mở ảnh nguồn (FS trước, HTTP sau)
        $sourceFs = storage_path('app/' . ltrim($relativePath, '/'));
        $sourceUrl = rtrim($publicBase, '/') . '/' . ltrim($relativePath, '/');

        try {
            $img = is_file($sourceFs) ? Image::make($sourceFs) : Image::make($sourceUrl);
        } catch (\Throwable $e) {
            // fallback dò file gốc cùng thư mục (như code cũ)
            $basenameNoExt = preg_replace('~\-wm$~', '', $imgName);
            $tryRel = trim($relativeOut, '/') . '/' . $basenameNoExt . '.jpg';
            $tryFs = storage_path('app/' . $tryRel);
            if (is_file($tryFs)) {
                try {
                    $img = Image::make($tryFs);
                } catch (\Throwable $e2) {
                    return false;
                }
            } else {
                return false;
            }
        }
        if (!$img)
            return false;

        // Auto-orient & kích thước
        $img->orientate();
        $w = $img->width();

        // 2) Dùng tile có sẵn
        if (!is_file($tileFs)) {
            return false;
        }

        // 3) Widen tile & fill
        try {
            $tileSize = (int) ceil($w / 3);
            $tile = Image::make($tileFs)->widen($tileSize);
            $img->fill($tile);
        } catch (\Throwable $e) {
            return false;
        }

        // 4) Lưu và trả URL
        $ok = $img->save($savePath, (int) $quality);

        // Giải phóng bộ nhớ (đặc biệt quan trọng khi payload lớn)
        if (method_exists($img, 'destroy')) {
            $img->destroy();
        }
        if (isset($tile) && method_exists($tile, 'destroy')) {
            $tile->destroy();
        }

        return $ok ? $publicUrl : false;
    }

    /**
     * Tối ưu: Cache theo (empno + time). Nếu tile đã tồn tại cho thời điểm đó -> dùng lại, không render lại.
     * Tên file vẫn là: "{$empno}-" . date("Ymd-hisA", strtotime($time)) . ".png"  (giữ logic cũ)
     */
    public static function renderPhotoWmV2($empno, $time, $loc, $inputText = null, $insType = null)
    {
        $factoryCode = $loc;
        $cSize = 2048;

        // ====== CACHE & tên file DETERMINISTIC theo $time ======
        $imageName = $empno . '-' . date("Ymd-hisA", strtotime($time));
        $outDir = storage_path("app/mklink_wm/wm-img");
        $outPath = $outDir . "/" . $imageName . ".png";

        if (is_file($outPath)) {
            // Tile đã có -> khỏi render lại
            return $imageName;
        }
        if (!is_dir($outDir)) {
            @mkdir($outDir, 0775, true);
        }
        // ========================================

        switch ($inputText) {
            case 'botWm':
                $fontSize = 320;
                break;
            case 'BOT-WM':
                $fontSize = 300;
                break;
            default:
                $fontSize = 350;
                break;
        }

        $yRatio = $fontSize * 0.35;
        $textOpacity = 0.3;
        $img = Image::canvas($cSize, $cSize);

        // watermark chính
        if ($inputText != 'wmPl') {
            $length = mb_strlen($factoryCode);
            if ($length > 8) {
                $factoryFontSize = $fontSize * 0.4;
            } elseif ($length > 4 && $length <= 8) {
                $factoryFontSize = $fontSize * 0.7;
            } else {
                $factoryFontSize = $fontSize;
            }

            $img->text($factoryCode, $cSize / 2, ($cSize / 2) + ($yRatio), function ($font) use ($factoryFontSize, $textOpacity) {
                $font->file(realpath('Roboto-Bold.ttf'));
                $font->align('center');
                $font->size($factoryFontSize);
                $font->color([255, 255, 255, $textOpacity]);
            });
        }

        $date = date('y-m-d H:i', strtotime($time));

        switch ($inputText) {
            case 'wmPl':
                $ftSize = 85;
                $ftText1 = $insType == 'indo' ? 'INDO Inspection , To KSO Only' : 'MEXICO - Labeling Proof';
                $space = $ftText1 . '               ';
                break;

            case 'botWm':
                $ftSize = $fontSize * 0.24;
                $ftText1 = $empno . '  ' . $date;
                $space = $ftText1 . '                       ';
                break;

            default:
                $ftSize = $fontSize * 0.28;
                $ftText1 = $empno . '  ' . $date;
                $space = $ftText1 . '                     ';
                break;
        }

        $space .= $ftText1;

        // Text watermark với góc nghiêng
        $img->text($space, 1024, 1024, function ($font) use ($ftSize, $textOpacity) {
            $font->file(realpath('Roboto-Bold.ttf'));
            $font->size($ftSize);
            $font->color([255, 255, 255, $textOpacity]);
            $font->align('center');
            $font->angle(45);
        });

        $img->text($space, 1024, 1024, function ($font) use ($ftSize, $textOpacity) {
            $font->file(realpath('Roboto-Bold.ttf'));
            $font->size($ftSize);
            $font->color([255, 255, 255, $textOpacity]);
            $font->align('center');
            $font->angle(-45);
        });

        // Lưu ra file (như cũ, nhưng theo $outPath đã tính ở trên)
        $img->save($outPath, 97);

        return $imageName;
    }

    public function watermarkSendSyno_old($fullUrl, $imgName, $outputFolder, $textColor, $text, $quality, $mode, $wmMode)
    {
        // Đảm bảo thư mục tồn tại
        if (!is_dir($outputFolder)) {
            @mkdir($outputFolder, 0775, true);
        }

        // Nơi LƯU (filesystem) và URL public để TRẢ VỀ
        $savePath = rtrim($outputFolder, '/\\') . '/' . $imgName . '.jpg';

        // Map từ storage_path('app') -> public base
        $storageRoot = rtrim(storage_path('app'), '/\\');
        $publicBase = 'http://gmo021.cansportsvg.com/api/storage/app';
        $relativeOut = ltrim(str_replace([$storageRoot, '\\'], ['', '/'], $outputFolder), '/');
        $publicUrl = rtrim($publicBase, '/') . '/' . $relativeOut . '/' . $imgName . '.jpg';

        // Chọn watermark PNG theo mode/wmMode
        if ($mode === 'pc') {
            $wmPngUrl = ($wmMode === 'normal')
                ? 'http://gmo021.cansportsvg.com/api/public/wm/wm-pc.png'
                : 'http://gmo021.cansportsvg.com/api/public/wm/wm-pl.png';
        } else {
            $wmPngUrl = 'http://gmo021.cansportsvg.com/api/public/wm/wm.png';
        }

        // Đọc ảnh gốc
        $im = @imagecreatefromjpeg($fullUrl);
        if (!$im) {
            // Fallback khi allow_url_fopen tắt hoặc không phải JPEG "chuẩn"
            $blob = @file_get_contents($fullUrl);
            if ($blob) {
                $im = @imagecreatefromstring($blob);
            }
        }
        if (!$im) {
            return false; // không đọc được ảnh gốc
        }

        // Đọc watermark PNG
        $scalestamp = @imagecreatefrompng($wmPngUrl);
        if (!$scalestamp) {
            imagedestroy($im);
            return false;
        }

        // Bật alpha để PNG giữ trong suốt
        imagealphablending($im, true);
        imagesavealpha($scalestamp, true);

        // Scale watermark theo chiều rộng ảnh gốc
        $inputImgSize = @getimagesize($fullUrl);
        $iWidth = $inputImgSize ? $inputImgSize[0] : imagesx($im);
        $stamp = @imagescale($scalestamp, $iWidth);
        if (!$stamp) {
            imagedestroy($im);
            imagedestroy($scalestamp);
            return false;
        }

        // Vị trí dán (góc dưới phải, không margin)
        $sx = imagesx($stamp);
        $sy = imagesy($stamp);
        $dstX = imagesx($im) - $sx;
        $dstY = imagesy($im) - $sy;

        imagecopy($im, $stamp, $dstX, $dstY, 0, 0, $sx, $sy);

        // Ghi file
        $ok = @imagejpeg($im, $savePath, (int) $quality);

        // Dọn bộ nhớ
        imagedestroy($im);
        imagedestroy($stamp);
        imagedestroy($scalestamp);

        // Thành công -> trả URL public, thất bại -> false
        return $ok ? $publicUrl : false;
    }
    public function getApprovedReasonsByEmpnoAndDate(Request $request)
    {
        $empno = trim((string)$request->input('empno', ''));
        $date  = trim((string)$request->input('date', ''));

        if ($empno === '' || $date === '') {
            return response()->json([
                'ok' => false,
                'message' => 'Missing empno or date. Example: empno=047409, date=2026-01-14'
            ], 422);
        }

        // -------- FIX LOGIC EMPNO --------
        $empnos = [$empno];

        $len = strlen($empno);

        // chỉ xử lý nếu có số 0 đầu và chiều dài > 5
        if ($len > 5 && str_starts_with($empno, '0')) {
            $trimmed = ltrim($empno, '0');

            // đảm bảo tối thiểu 5 chữ số
            if (strlen($trimmed) < 5) {
                // bù lại số 0 cho đủ 5 số
                $trimmed = str_pad($trimmed, 5, '0', STR_PAD_LEFT);
            }

            $empnos[] = $trimmed;
        }

        // unique + reset index
        $empnos = array_values(array_unique($empnos));
        // --------------------------------

        $rows = pabDataMdl::query()
            ->select(['id', 'submit_by_id', 'status', 'period', 'reason', 'created_at'])
            ->where('status', 'approve')
            ->whereRaw("JSON_CONTAINS(period, JSON_QUOTE(?), '$')", [$date])
            ->whereIn('submit_by_id', $empnos)
            // ưu tiên empno user nhập trước
            ->orderByRaw("CASE WHEN submit_by_id = ? THEN 0 ELSE 1 END", [$empno])
            ->orderByDesc('created_at')
            ->get();

        $orders = $rows->map(function ($r) {
            $decodedReasons = [];
            if (!empty($r->reason)) {
                $tmp = json_decode($r->reason, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($tmp)) {
                    $decodedReasons = $tmp;
                }
            }

            return [
                'order_id'     => (int)$r->id,
                'submit_by_id' => (string)$r->submit_by_id,
                'created_at'   => (string)$r->created_at,
                'reasons'      => $decodedReasons,
            ];
        })->values();

        return response()->json([
            'ok' => true,
            'empno_input' => $empno,
            'empno_candidates' => $empnos,
            'date' => $date,
            'count_orders' => $orders->count(),
            'orders' => $orders,
        ]);
    }
    public function getInfoAndOrdersByEmpNo(Request $req)
    {
        $empno = trim((string)$req->input('empno', ''));
        $date  = trim((string)$req->input('date', date('Y-m-d')));

        if ($empno === '') {
            return response()->json(['error' => 'Vui lòng truyền empno'], 400);
        }

        // -------- Xây danh sách empno fallback (giống cả 2 hàm cũ) --------
        $hasLetter = preg_match('/[a-zA-Z]/', $empno);
        $empnos    = [$empno];

        if (!$hasLetter) {
            $len = strlen($empno);
            if ($len > 5 && str_starts_with($empno, '0')) {
                $trimmed = ltrim($empno, '0');
                if (strlen($trimmed) < 5) {
                    $trimmed = str_pad($trimmed, 5, '0', STR_PAD_LEFT);
                }
                $empnos[] = $trimmed;
            }
        }
        $empnos = array_values(array_unique($empnos));
        // ------------------------------------------------------------------

        // === 1. Lấy thông tin user ===
        if ($hasLetter) {
            $user = globalUser::where('group_empno', $empno)->first();
        } else {
            $user = globalUser::whereIn('empno', $empnos)
                ->orderByRaw("CASE WHEN empno = ? THEN 0 ELSE 1 END", [$empno])
                ->first();
        }

        if (!$user) {
            return response()->json(['error' => 'User not found with empno: ' . $empno], 404);
        }

        // === 2. Lấy đơn đăng ký hôm nay ===
        $rows = pabDataMdl::query()
            ->select(['id', 'submit_by_id', 'status', 'period', 'reason', 'created_at'])
            ->where('status', 'approve')
            ->whereRaw("JSON_CONTAINS(period, JSON_QUOTE(?), '$')", [$date])
            ->whereIn('submit_by_id', $empnos)
            ->orderByRaw("CASE WHEN submit_by_id = ? THEN 0 ELSE 1 END", [$empno])
            ->orderByDesc('created_at')
            ->get();

        $orders = $rows->map(function ($r) {
            $decodedReasons = [];
            if (!empty($r->reason)) {
                $tmp = json_decode($r->reason, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($tmp)) {
                    $decodedReasons = $tmp;
                }
            }
            return [
                'order_id'     => (int)$r->id,
                'submit_by_id' => (string)$r->submit_by_id,
                'created_at'   => (string)$r->created_at,
                'reasons'      => $decodedReasons,
            ];
        })->values();

        // === 3. Trả về một lần ===
        return response()->json([
            'ok'           => true,
            'user'         => [
                'id'          => $user->id,
                'name'        => $user->name,
                'email'       => $user->email,
                'empno'       => $user->empno,
                'group_empno' => $user->group_empno,
                'high_dept'   => $user->high_dept,
                'language'    => $user->language,
                'dept'        => $user->dept,
                'active'      => $user->active,
            ],
            'empno_input'      => $empno,
            'empno_candidates' => $empnos,
            'date'             => $date,
            'count_orders'     => $orders->count(),
            'orders'           => $orders,
        ]);
    }
}
