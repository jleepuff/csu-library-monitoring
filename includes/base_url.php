<?php

if (!isset($base_url)) {
    $base_url = "";
    $doc_root = isset($_SERVER["DOCUMENT_ROOT"]) ? realpath($_SERVER["DOCUMENT_ROOT"]) : false;
    $app_root = realpath(dirname(__DIR__));

    if ($doc_root !== false && $app_root !== false) {
        $doc_root_norm = rtrim(str_replace("\\", "/", $doc_root), "/");
        $app_root_norm = rtrim(str_replace("\\", "/", $app_root), "/");

        if (stripos($app_root_norm, $doc_root_norm) === 0) {
            $relative = substr($app_root_norm, strlen($doc_root_norm));
            $base_url = ($relative === "/" || $relative === false) ? "" : rtrim($relative, "/");
        }
    }
}
