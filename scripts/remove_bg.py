#!/usr/bin/env python3
"""Remove image background using rembg for Dynamic LMS Konstanta student portraits."""

from __future__ import annotations

import os
import sys
from pathlib import Path


def configure_stdio() -> None:
    """Prevent Windows cp1252 UnicodeEncodeError from tqdm/onnxruntime output."""
    for stream in (sys.stdout, sys.stderr):
        if hasattr(stream, "reconfigure"):
            try:
                stream.reconfigure(encoding="utf-8", errors="replace")
            except Exception:
                pass


def import_dependencies():
    try:
        from PIL import Image, ImageOps
    except BaseException as exc:
        sys.stderr.write(f"MISSING_PILLOW: {type(exc).__name__}: {exc}\n")
        sys.exit(2)

    try:
        from rembg import new_session, remove
    except BaseException as exc:
        sys.stderr.write(f"MISSING_REMBG: {type(exc).__name__}: {exc}\n")
        sys.exit(2)

    return Image, ImageOps, new_session, remove


def crop_portrait_padding(image):
    """Trim excessive empty transparent margins while keeping the base flush for 3D pedestal standing."""
    bbox = image.getbbox()
    if bbox is None:
        return image

    left, top, right, bottom = bbox
    width, height = image.size
    pad_x = max(4, int((right - left) * 0.04))
    pad_top = max(4, int((bottom - top) * 0.04))

    crop_box = (
        max(0, left - pad_x),
        max(0, top - pad_top),
        min(width, right + pad_x),
        bottom,
    )
    return image.crop(crop_box)


def main() -> int:
    configure_stdio()

    if len(sys.argv) < 2:
        sys.stderr.write("USAGE: remove_bg.py <input_path> <output_png_path> [model_name]\n")
        return 1

    if sys.argv[1] == "--check":
        import_dependencies()
        sys.stdout.write("OK\n")
        return 0

    if sys.argv[1] == "--warmup":
        model_name = sys.argv[2] if len(sys.argv) >= 3 and sys.argv[2].strip() else "u2net_human_seg"
        _, _, new_session, _ = import_dependencies()
        new_session(model_name)
        sys.stdout.write(f"WARMED:{model_name}\n")
        return 0

    if len(sys.argv) < 3:
        sys.stderr.write("USAGE: remove_bg.py <input_path> <output_png_path> [model_name]\n")
        return 1

    input_path = Path(sys.argv[1])
    output_path = Path(sys.argv[2])
    model_name = sys.argv[3].strip() if len(sys.argv) >= 4 and sys.argv[3].strip() else "u2net_human_seg"

    if not input_path.is_file():
        sys.stderr.write(f"INPUT_NOT_FOUND: {input_path}\n")
        return 3

    Image, ImageOps, new_session, remove = import_dependencies()

    try:
        with Image.open(input_path) as raw:
            # Normalize EXIF orientation from smartphone cameras before segmentation.
            transposed = ImageOps.exif_transpose(raw)
            img = transposed.convert("RGB")
            img.thumbnail((1200, 1200), Image.Resampling.LANCZOS)

        session = new_session(model_name)
        cutout = remove(img, session=session)
        if not isinstance(cutout, Image.Image):
            from io import BytesIO
            cutout = Image.open(BytesIO(cutout)).convert("RGBA")
        else:
            cutout = cutout.convert("RGBA")

        cutout = crop_portrait_padding(cutout)

        output_path.parent.mkdir(parents=True, exist_ok=True)
        cutout.save(output_path, format="PNG", optimize=True)
        sys.stdout.write("OK\n")
        return 0
    except BaseException as exc:
        sys.stderr.write(f"REMBG_RUNTIME_ERROR: {type(exc).__name__}: {exc}\n")
        return 4


if __name__ == "__main__":
    os.environ.setdefault("OMP_NUM_THREADS", "4")
    raise SystemExit(main())
