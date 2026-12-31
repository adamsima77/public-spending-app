import { ChangeDetectionStrategy, Component, input } from '@angular/core';
import { FormControl, ReactiveFormsModule } from '@angular/forms';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatSelectModule } from '@angular/material/select';

@Component({
  selector: 'app-filter-boolean',
  imports: [ReactiveFormsModule, MatFormFieldModule, MatSelectModule],
  templateUrl: './filter-boolean.html',
  styleUrl: './filter-boolean.scss',
  changeDetection: ChangeDetectionStrategy.OnPush,
})
export class FilterBoolean {
  readonly label = input.required<string>();
  readonly control = input.required<FormControl<boolean | null>>();
  readonly trueLabel = input('Áno');
  readonly falseLabel = input<string | null>('Nie');
}
