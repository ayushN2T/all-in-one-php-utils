# Site Ops Utility

![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)
![License](https://img.shields.io/badge/License-MIT-green?style=for-the-badge)
![Size](https://img.shields.io/badge/Size-Single%20File-blue?style=for-the-badge)
![Style](https://img.shields.io/badge/Style-Dark%20Mode-0f172a?style=for-the-badge)

A powerful, single-file PHP utility for managing website file operations directly from the browser. Designed with a premium, modern dark UI.

## 🚀 Features

### 📦 Zip Management
- **Create Archives**: Easily zip files or entire directories.
- **Recursive**: Handles nested folders automatically.
- **Download**: One-click download for created zip files.

### 📂 Unzip / Extract
- **Upload & Extract**: Upload `.zip` files from your computer and extract them instantly.
- **Local Extraction**: Extract existing zip files already on your server.
- **Custom Destination**: Choose exactly where files should go.

### 🔗 Symlink Creator
- **Easy Linking**: Create symbolic links for files or directories.
- **Auto-Fill**: Select a target from the file browser to auto-populate paths.
- **Custom Destinations**: Place symlinks anywhere on the server.

### 🎨 Modern UI
- **Dark Mode**: Sleek, professional interface that's easy on the eyes.
- **File Browser**: Integrated file explorer to navigate your server.
- **Responsive**: Works on desktop and mobile.

---

## 🛠️ Installation

1.  **Download** the `allinone.php` file.
2.  **Upload** it to the root directory (or any sub-directory) of your PHP project.
3.  **Access** it via your browser:
    ```
    https://yourdomain.com/allinone.php
    ```

## 📖 Usage

### Zipping
1.  Navigate to the **Zip** tab.
2.  Select a file or folder from the list below.
3.  (Optional) Rename the output file.
4.  Click **Create Zip**.

### Unzipping
1.  Navigate to the **Unzip** tab.
2.  **Upload** a file OR select a **Local** zip file.
3.  Set the destination folder.
4.  Click **Extract Here**.

### Symlinking
1.  Navigate to the **Symlink** tab.
2.  Select the **Target** file/folder from the list.
3.  Set the **Destination Directory** (where the link will be created).
4.  Give your link a **Name**.
5.  Click **Create Symlink**.

---

## ⚠️ Security Warning

> [!CAUTION]
> **THIS SCRIPT IS POWERFUL.**
> It allows file system modifications, creation, and deletion (via overwrites).
>
> **ALWAYS DELETE THIS FILE AFTER USE.**
> Do not leave it permanently on a public server without additional access protection (like Basic Auth or IP restriction).

---

## 📄 License

This project is open-source and available under the [MIT License](LICENSE).
