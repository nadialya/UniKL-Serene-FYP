<?php
session_start();
require 'cloudinary_config.php';

use Cloudinary\Api\Upload\UploadApi;

if (!isset($_SESSION['form_type'])) {
    die("Error: Form type not specified.");
}

$form_type = $_SESSION['form_type'];
$uploadApi = new UploadApi();
include 'db_connection.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $image_url = null;
        if (isset($_FILES['item_photo']) && is_uploaded_file($_FILES['item_photo']['tmp_name'])) {
            $upload_result = $uploadApi->upload($_FILES['item_photo']['tmp_name'], ['folder' => 'unikl_items']);
            $image_url = $upload_result['secure_url'] ?? null;
        }

        $req_image_url = null;
        if ($form_type === 'exchange' && isset($_FILES['req_item_photo']) && is_uploaded_file($_FILES['req_item_photo']['tmp_name'])) {
            $req_upload_result = $uploadApi->upload($_FILES['req_item_photo']['tmp_name'], ['folder' => 'unikl_items']);
            $req_image_url = $req_upload_result['secure_url'] ?? null;
        }

        switch ($form_type) {
            case 'buy':
                $data = $_SESSION['buy_data'] ?? null;
                if (!$data || !$image_url) die("Missing buy form data or image.");
                $stmt = $con->prepare("INSERT INTO buy_form (item_name, category, item_status, budget, description, name, email, phone, user_id, image_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("sssdssssss", $data['item_name'], $data['category'], $data['item_status'], $data['budget'], $data['description'], $data['name'], $data['email'], $data['phone'], $data['user_id'], $image_url);
                $redirect_page = 'marketpost.php';
                break;

            case 'sell':
                $data = $_SESSION['sell_data'] ?? null;
                if (!$data || !$image_url) die("Missing sell form data or image.");
                $stmt = $con->prepare("INSERT INTO sell_form (category, item_name, condition_rating, item_status, price, description, name, email, phonenum, user_id, image_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("ssissssssss", $data['category'], $data['item_name'], $data['condition_rating'], $data['item_status'], $data['price'], $data['description'], $data['name'], $data['email'], $data['phonenum'], $data['user_id'], $image_url);
                $redirect_page = 'marketpost.php';
                break;

            case 'exchange':
                $data = $_SESSION['exchange_data'] ?? null;
                if (!$data || !$image_url || !$req_image_url) die("Missing exchange form data or images.");
                $stmt = $con->prepare("INSERT INTO exchange_form (item_category, item_name, condition_rating, item_status, item_value, description, req_category, req_name, req_status, req_desc, name, email, phone, user_id, image_url, req_image_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("ssisssssssssssss", $data['item_category'], $data['item_name'], $data['condition_rating'], $data['item_status'], $data['item_value'], $data['description'], $data['req_category'], $data['req_name'], $data['req_status'], $data['req_desc'], $data['name'], $data['email'], $data['phonenum'], $data['user_id'], $image_url, $req_image_url);
                $redirect_page = 'marketpost.php';
                break;

            case 'lost_found':
                $data = $_SESSION['lost_data'] ?? null;
                if (!$data || !$image_url) die("Missing lost/found form data or image.");
                $stmt = $con->prepare("INSERT INTO lost_items (category, item_name, post_type, location, date, name, email, phonenum, user_id, image_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("ssssssssss", $data['category'], $data['item_name'], $data['post_type'], $data['location'], $data['date'], $data['name'], $data['email'], $data['phonenum'], $data['user_id'], $image_url);
                $redirect_page = 'item.php';
                break;

            case 'housing':
                $data = $_SESSION['housing_data'] ?? null;
                if (!$data || !$image_url) die("Missing housing form data or image.");
                $stmt = $con->prepare("INSERT INTO housing_form (title, post_type, property_type, preferred_gender, rental_price, location, facilities, property_features, description, availability_date, name, email, phone, user_id, image_url, date_posted) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                $stmt->bind_param("sssssssssssssis", $data['title'], $data['post_type'], $data['property_type'], $data['preferred_gender'], $data['rental_price'], $data['location'], $data['facilities'], $data['property_features'], $data['description'], $data['availability_date'], $data['name'], $data['email'], $data['phone'], $data['user_id'], $image_url);
                $redirect_page = 'housingpost.php';
                break;

            default:
                die("Unknown form type.");
        }

        if ($stmt->execute()) {
            unset($_SESSION["{$form_type}_data"]);
            $_SESSION['form_type'] = null;
            header("Location: $redirect_page");
            exit();
        } else {
            die("Error saving to DB: " . $stmt->error);
        }
    } catch (Exception $e) {
        die("Cloudinary upload error: " . $e->getMessage());
    }
} else {
    echo "<script>console.log('Cloudinary configured. Awaiting file submission...');</script>";
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Item Photo - UniKL Serene</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            display: flex;
            min-height: 100vh;
            background-color: #f5f8fa;
            color: #333;
            flex-direction: column;


        }

        .content {
            margin-left: 250px;
            padding: 30px;
            flex: 1;
            background-color: #f5f8fa;
            transition: margin-left 0.3s ease;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            display: block;

        }

        .upload-container {
            width: 100%;
            max-width: 1500px;
            height: 600px;
            padding: 40px;
            background: rgba(255, 255, 255, 0.85);
            border-radius: 15px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            text-align: center;
            margin: 0 auto;

        }

        .upload-container-large {
            height: auto;

        }

        .upload-box {
            border: 2px dashed #bdd5e7;
            border-radius: 12px;
            height: 420px;
            padding: 40px;
            background-color: #f9fbfc;
            cursor: pointer;
            transition: border-color 0.3s;
            position: relative;
        }

        .upload-box:hover {
            border-color: #58afc9;
        }

        .upload-box img {
            width: 150px;
            margin-bottom: 20px;
        }

        .upload-box p {
            font-size: 25px;
            color: #58afc9;
            margin-bottom: 10px;
        }

        .upload-box span {
            color: #869fa7;
            text-decoration: underline;
            cursor: pointer;
        }

        .upload-box span:hover {
            color: #58afc9;
        }

        /* Hidden file input */
        #file-input {
            display: none;
        }

        /* Submit button */
        .submit-button {
            margin-top: 20px;
            padding: 10px 20px;
            font-size: 18px;
            color: #fff;
            background-color: #58afc9;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .submit-button:hover {
            background-color: #4698b5;
        }

        /* File name display */
        #file-name-display {
            margin-top: 15px;
            font-size: 18px;
            color: #333;
        }

        /* Highlight on drag */
        .upload-box.dragover {
            border-color: #4698b5;
            background-color: #f0f8ff;
        }
    </style>
</head>

<body>
    <?php include 'headernmenu.php'; ?>

    <div class="content">
        <div class="upload-container <?php echo ($form_type === 'exchange') ? 'upload-container-large' : ''; ?>">
            <h1>Upload Item Photo</h1><br>
            <form action="upload.php" method="POST" enctype="multipart/form-data">

                <?php if ($form_type === 'exchange'): ?>
                    <!-- First upload: User's item -->
                    <div class="upload-box" id="upload-box-main">
                        <p><strong>Your Item Photo</strong></p>
                        <img src="images/image.png" alt="Upload Icon">
                        <p>Drop your image here, or <span id="browse-btn-main">browse</span></p><br>
                        <input type="file" id="file-input-main" name="item_photo" accept="image/*" style="display:none;" required>
                        <div id="file-name-display-main"></div>
                    </div>
                    <br>

                    <!-- Second upload: Requested item -->
                    <div class="upload-box" id="upload-box-req">
                        <p><strong>Requested Item Photo</strong></p>
                        <img src="images/image.png" alt="Upload Icon">
                        <p>Drop your image here, or <span id="browse-btn-req">browse</span></p><br>
                        <input type="file" id="file-input-req" name="req_item_photo" accept="image/*" style="display:none;" required>
                        <div id="file-name-display-req"></div>
                    </div>
                <?php else: ?>
                    <!-- Single upload for other types -->
                    <div class="upload-box" id="upload-box">
                        <img src="images/image.png" alt="Upload Icon">
                        <p>Drop your image here, or <span id="browse-btn">browse</span></p><br>
                        <input type="file" id="file-input" name="item_photo" accept="image/*" style="display:none;" required>
                        <div id="file-name-display"></div>
                    </div>
                <?php endif; ?>


                <button type="submit" class="submit-button">Submit</button>
            </form>
        </div>
    </div>
    <script>
        function setupUploadBox(boxId, inputId, browseId, displayId) {
            const uploadBox = document.getElementById(boxId);
            const fileInput = document.getElementById(inputId);
            const fileNameDisplay = document.getElementById(displayId);
            const browseBtn = document.getElementById(browseId);

            // Open file input dialog
            browseBtn.addEventListener('click', (e) => {
                e.preventDefault();
                fileInput.click();
            });

            // Allow clicking anywhere in the box
            uploadBox.addEventListener('click', (e) => {
                if (e.target !== browseBtn) {
                    fileInput.click();
                }
            });

            // Display file name
            fileInput.addEventListener('change', () => {
                if (fileInput.files.length > 0) {
                    fileNameDisplay.textContent = `Selected file: ${fileInput.files[0].name}`;
                } else {
                    fileNameDisplay.textContent = '';
                }
            });

            // Drag and drop
            ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
                uploadBox.addEventListener(eventName, e => {
                    e.preventDefault();
                    e.stopPropagation();
                });
            });

            uploadBox.addEventListener('dragover', () => {
                uploadBox.classList.add('dragover');
            });

            uploadBox.addEventListener('dragleave', () => {
                uploadBox.classList.remove('dragover');
            });

            uploadBox.addEventListener('drop', (e) => {
                uploadBox.classList.remove('dragover');
                const files = e.dataTransfer.files;
                if (files.length > 0) {
                    fileInput.files = files;
                    fileNameDisplay.textContent = `Selected file: ${files[0].name}`;
                }
            });
        }

        // Detect form type
        const formType = "<?php echo $form_type; ?>";

        // Apply to both boxes if exchange
        if (formType === 'exchange') {
            setupUploadBox('upload-box-main', 'file-input-main', 'browse-btn-main', 'file-name-display-main');
            setupUploadBox('upload-box-req', 'file-input-req', 'browse-btn-req', 'file-name-display-req');
        } else {
            setupUploadBox('upload-box', 'file-input', 'browse-btn', 'file-name-display');
        }
    </script>

</body>

</html>