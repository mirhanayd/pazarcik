import { ImageManipulator, SaveFormat } from 'expo-image-manipulator';
import * as ImagePicker from 'expo-image-picker';
import type { UploadImage } from './api';

const MAX_EDGE = 1600;

async function prepare(uri: string, index: number): Promise<UploadImage> {
  const rendered = await ImageManipulator.manipulate(uri, { maxWidth: MAX_EDGE, maxHeight: MAX_EDGE }).renderAsync();
  const saved = await rendered.saveAsync({ compress: 0.8, format: SaveFormat.JPEG });

  return { uri: saved.uri, name: `photo-${Date.now()}-${index}.jpg`, type: 'image/jpeg' };
}

export async function pickPhotos(source: 'camera' | 'gallery', limit: number): Promise<UploadImage[]> {
  if (limit <= 0) {
    return [];
  }

  const permission =
    source === 'camera'
      ? await ImagePicker.requestCameraPermissionsAsync()
      : await ImagePicker.requestMediaLibraryPermissionsAsync();

  if (!permission.granted) {
    return [];
  }

  const result =
    source === 'camera'
      ? await ImagePicker.launchCameraAsync({ mediaTypes: ['images'], quality: 1 })
      : await ImagePicker.launchImageLibraryAsync({
          mediaTypes: ['images'],
          allowsMultipleSelection: true,
          selectionLimit: limit,
          quality: 1,
        });

  if (result.canceled) {
    return [];
  }

  return Promise.all(result.assets.slice(0, limit).map((asset, index) => prepare(asset.uri, index)));
}
