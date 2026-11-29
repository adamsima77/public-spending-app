import { ChangeDetectionStrategy, Component, inject } from '@angular/core';
import { MatAccordion } from '@angular/material/expansion';

@Component({
  changeDetection: ChangeDetectionStrategy.OnPush,
  hostDirectives: [{ directive: MatAccordion, inputs: ['multi'] }],
  selector: 'app-accordion',
  styleUrl: './accordion.scss',
  template: '<ng-content />',
})
export class Accordion {
  constructor() {
    const accordion = inject(MatAccordion);

    accordion.displayMode = 'flat';
    accordion.multi = true;
  }
}
