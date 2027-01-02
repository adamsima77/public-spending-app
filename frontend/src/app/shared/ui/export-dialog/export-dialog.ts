import { Component, inject } from '@angular/core';
import { MAT_DIALOG_DATA, MatDialogModule } from '@angular/material/dialog';
import { MatButtonModule } from '@angular/material/button';
import { MatIcon } from '@angular/material/icon';

export interface ExportDialogData {
  title: string;
  description: string;
}

@Component({
  imports: [MatDialogModule, MatButtonModule, MatIcon],
  selector: 'app-export-dialog',
  styleUrl: './export-dialog.scss',
  templateUrl: './export-dialog.html',
})
export class ExportDialog {
  readonly data = inject<ExportDialogData>(MAT_DIALOG_DATA);
}
