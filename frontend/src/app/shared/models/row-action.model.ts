export interface RowAction<T> {
  icon: string;
  label: string;
  run: (row: T) => void;
  visible?: (row: T) => boolean;
  danger: true;
}
