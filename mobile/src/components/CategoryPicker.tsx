import { useState } from 'react';
import { t } from '@/lib/i18n';
import type { CategoryNode } from '@/lib/types';
import { OptionSheet, type Option } from './OptionSheet';
import { Row } from './ui';

export function categoryName(categories: CategoryNode[], id: number | null): string | undefined {
  for (const parent of categories) {
    if (parent.id === id) {
      return parent.name;
    }

    const child = parent.children.find((item) => item.id === id);

    if (child) {
      return `${parent.name} › ${child.name}`;
    }
  }

  return undefined;
}

export function CategoryPicker({
  categories,
  value,
  onChange,
  allowAll = false,
}: {
  categories: CategoryNode[];
  value: number | null;
  onChange: (id: number | null) => void;
  allowAll?: boolean;
}) {
  const [open, setOpen] = useState(false);

  const options: Option<number | null>[] = [
    ...(allowAll ? [{ value: null, label: t('search.allCategories') }] : []),
    ...categories.flatMap((parent) =>
      parent.children.length === 0
        ? [{ value: parent.id, label: parent.name }]
        : [
            { value: parent.id, label: parent.name },
            ...parent.children.map((child) => ({ value: child.id, label: child.name, indent: true })),
          ],
    ),
  ];

  return (
    <>
      <Row
        label={t('sell.fieldCategory')}
        value={categoryName(categories, value) ?? (allowAll ? t('search.allCategories') : t('common.select'))}
        onPress={() => setOpen(true)}
      />
      <OptionSheet
        visible={open}
        title={t('sell.fieldCategory')}
        options={options}
        selected={value}
        onSelect={onChange}
        onClose={() => setOpen(false)}
      />
    </>
  );
}
