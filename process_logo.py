from PIL import Image
import sys

def process_logo(input_path, output_path, tolerance=30):
    img = Image.open(input_path).convert("RGBA")
    
    # Upscale using LANCZOS for best quality
    new_size = (512, int(512 * img.height / img.width))
    img = img.resize(new_size, Image.Resampling.LANCZOS)
    
    data = img.getdata()
    new_data = []
    
    for item in data:
        # Check if pixel is close to white
        if item[0] >= 255 - tolerance and item[1] >= 255 - tolerance and item[2] >= 255 - tolerance:
            new_data.append((255, 255, 255, 0)) # Transparent
        else:
            new_data.append(item)
            
    img.putdata(new_data)
    img.save(output_path, "PNG")

if __name__ == "__main__":
    process_logo(sys.argv[1], sys.argv[2])
